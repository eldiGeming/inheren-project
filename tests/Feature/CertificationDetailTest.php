<?php

namespace Tests\Feature;

use App\Models\Certification;
use App\Models\Company;
use App\Models\TypeCertificate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The public detail page of one certificate (/certification/{id}), outside the certification login.
 */
class CertificationDetailTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_detail_page_shows_the_certificate(): void
    {
        $certification = $this->certification();

        $this->get(route('certification.show', $certification->id_certification))
            ->assertOk()
            ->assertSee('PT Contoh Lokal')
            ->assertSee('ISO 9001:2015')
            ->assertSee('0010111026')
            ->assertDontSee('{{', false);
    }

    #[Test]
    public function a_deleted_or_unknown_certificate_is_not_found(): void
    {
        $certification = $this->certification(['is_deleted' => 1]);

        $this->get(route('certification.show', $certification->id_certification))->assertNotFound();
        $this->get(route('certification.show', $certification->id_certification + 1))->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function certification(array $attributes = []): Certification
    {
        $company = Company::forceCreate([
            'name_company' => 'PT Contoh Lokal',
            'address_company' => 'Jakarta',
            'phone_company' => '0215550100',
            'email_company' => 'kontak@contoh.test',
            'description_company' => 'Perusahaan contoh',
            'logo_company' => '',
        ]);

        $type = TypeCertificate::forceCreate([
            'type_certificate' => 'ISO 9001:2015',
            'description_certificate' => 'Quality Management System',
        ]);

        return Certification::forceCreate([
            'id_company' => $company->id_company,
            'id_type_certificate' => $type->id_type_certificate,
            'number_certificate' => '0010111026',
            'barcode_certificate' => '0010111026',
            'issues_date' => '2026-10-01',
            'expired_date' => '2027-10-01',
            ...$attributes,
        ]);
    }
}
