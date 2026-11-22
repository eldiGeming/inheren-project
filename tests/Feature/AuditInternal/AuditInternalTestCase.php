<?php

namespace Tests\Feature\AuditInternal;

use App\Http\Middleware\SetAuditInternalContext;
use Tests\TestCase;

/**
 * Tests of the internal audit module run in the same context as its routes: the "audit" guard is the
 * default (so actingAs() logs in an audit account), Indonesian locale and Jakarta time. Livewire::test()
 * skips route middleware, which is why the context is applied here as well.
 */
abstract class AuditInternalTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        SetAuditInternalContext::apply();
    }
}
