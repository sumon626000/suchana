<?php

namespace Tests\Unit;

use App\Models\Branch;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class BranchMapLinkTest extends TestCase
{
    #[Test]
    public function it_prefers_explicit_map_url(): void
    {
        $branch = new Branch([
            'map_url' => 'https://maps.google.com/?q=sylhet',
            'address' => 'Zindabazar, Sylhet',
            'name_en' => 'Sylhet',
        ]);

        $this->assertSame('https://maps.google.com/?q=sylhet', $branch->mapLink());
    }

    #[Test]
    public function it_builds_search_link_from_address_when_map_url_missing(): void
    {
        $branch = new Branch([
            'address' => 'Jamal Khan, Chattogram 4000',
            'name_en' => 'Chattogram',
        ]);

        $this->assertSame(
            'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Jamal Khan, Chattogram 4000'),
            $branch->mapLink()
        );
    }

    #[Test]
    public function it_falls_back_to_branch_name_when_address_missing(): void
    {
        $branch = new Branch([
            'name_en' => 'Khulna Branch',
            'name_bn' => 'খুলনা শাখা',
        ]);

        $this->assertSame(
            'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Khulna Branch, Bangladesh'),
            $branch->mapLink()
        );
    }

    #[Test]
    public function it_returns_null_when_no_location_data(): void
    {
        $branch = new Branch([]);

        $this->assertNull($branch->mapLink());
    }
}
