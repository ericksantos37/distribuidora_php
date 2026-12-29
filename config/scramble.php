<?php

use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;

// Só o que difere do padrão do pacote: mostra na documentação quais rotas exigem login.
return [
    'security_strategy' => MiddlewareAuthSecurityStrategy::class,
];
