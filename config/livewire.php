<?php

/*
 * Only the keys this app changes; Livewire merges the rest from its own config.
 * Every Livewire page belongs to the internal audit module, so full-page components render in the audit
 * layout instead of resources/views/layouts/app.blade.php (the certification app's Bootstrap layout).
 */
return [
    'component_layout' => 'audit.layouts.app',
];
