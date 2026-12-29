<script setup>
import { formatPhone, formatZipCode } from '../utils/address';

defineProps({
    name: { type: String, required: true },
    phone: { type: String, required: true },
    address: { type: Object, required: true },
});
</script>

<template>
    <address class="wrap-anywhere not-italic">
        {{ name }}<br />
        {{ formatPhone(phone) }}<br />
        {{ address.street }}, {{ address.number }}{{ address.complement ? `, ${address.complement}` : '' }}<br />
        {{ address.neighborhood }}, {{ address.city }}/{{ address.state }}<br />
        CEP {{ formatZipCode(address.zip_code) }}
    </address>
</template>
