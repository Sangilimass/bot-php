<?php
// File: tests/Unit/AffiliateLinkBuilderTest.php
namespace Tests\Unit;

use App\Services\AffiliateLinkBuilder;
use PHPUnit\Framework\TestCase;

class AffiliateLinkBuilderTest extends TestCase
{
    private AffiliateLinkBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new AffiliateLinkBuilder('sangili428203-21');
    }

    public function test_builds_affiliate_link()
    {
        $url = 'https://www.amazon.in/dp/B08N5WRWNW';
        $expected = 'https://www.amazon.in/dp/B08N5WRWNW?tag=sangili428203-21';
        
        $this->assertEquals($expected, $this->builder->build($url));
    }

    public function test_replaces_existing_tag()
    {
        $url = 'https://www.amazon.in/dp/B08N5WRWNW?tag=oldtag&param=value';
        $expected = 'https://www.amazon.in/dp/B08N5WRWNW?tag=sangili428203-21&param=value';
        
        $this->assertEquals($expected, $this->builder->build($url));
    }
}