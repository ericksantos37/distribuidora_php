<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Product::IMAGE_DISK);
        $this->product = Product::factory()->create(['slug' => 'pilsen']);
        $this->url = "/api/admin/products/{$this->product->id}/image";
    }

    private function upload(UploadedFile $file)
    {
        return $this->post($this->url, ['image' => $file], ['Accept' => 'application/json']);
    }

    /** Arquivo de verdade: os simulados deduzem o tipo pela extensão, não pelo conteúdo. */
    private function realFile(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, 'image/jpeg', null, true);
    }

    public function test_image_is_stored_and_shown_in_the_catalog(): void
    {
        Sanctum::actingAs(User::factory()->role(UserRole::Employee)->create());

        // Sem foto: o catálogo usa a imagem padrão; a administração mostra null.
        $default = asset('images/sem-foto.svg');
        $this->assertFileExists(public_path('images/sem-foto.svg'));
        $this->getJson('/api/products/pilsen')->assertJsonPath('data.image_url', $default);
        $this->getJson('/api/products/suggestions?search='.urlencode($this->product->name))->assertJsonPath('data.0.image_url', $default);
        $this->getJson("/api/admin/products/{$this->product->id}")->assertJsonPath('data.image_url', null);

        $url = $this->upload(UploadedFile::fake()->image('foto.jpg'))->assertOk()->json('data.image_url');

        $path = $this->product->fresh()->image_path;
        Storage::disk(Product::IMAGE_DISK)->assertExists($path);
        $this->assertStringEndsWith($path, $url);
        $this->getJson('/api/products/pilsen')->assertJsonPath('data.image_url', $url);
        $this->getJson('/api/products')->assertJsonPath('data.0.image_url', $url);
    }

    public function test_old_file_is_deleted_when_image_is_replaced_removed_or_product_is_deleted(): void
    {
        Sanctum::actingAs(User::factory()->role(UserRole::Admin)->create());
        $disk = Storage::disk(Product::IMAGE_DISK);

        $this->upload(UploadedFile::fake()->image('a.png'))->assertOk();
        $this->upload(UploadedFile::fake()->image('b.png'))->assertOk();
        $this->assertSame([$this->product->fresh()->image_path], $disk->allFiles());

        $this->deleteJson($this->url)->assertNoContent();
        $this->assertNull($this->product->fresh()->image_path);
        $this->assertSame([], $disk->allFiles());

        $this->upload(UploadedFile::fake()->image('c.png'))->assertOk();
        $this->deleteJson("/api/admin/products/{$this->product->id}")->assertNoContent();
        $this->assertSame([], $disk->allFiles());
    }

    public function test_only_images_up_to_2mb_are_accepted(): void
    {
        Sanctum::actingAs(User::factory()->role(UserRole::Admin)->create());

        $this->upload(UploadedFile::fake()->image('grande.jpg')->size(2049))->assertJsonValidationErrors('image');
        $this->upload($this->realFile('falsa.jpg', '<?php echo 1;'))->assertJsonValidationErrors('image');
        $this->upload($this->realFile('v.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'))->assertJsonValidationErrors('image');
        $this->assertSame([], Storage::disk(Product::IMAGE_DISK)->allFiles());
    }

    public function test_upload_requires_staff_role(): void
    {
        $this->upload(UploadedFile::fake()->image('a.jpg'))->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->upload(UploadedFile::fake()->image('a.jpg'))->assertForbidden();
        $this->deleteJson($this->url)->assertForbidden();
    }
}
