<?php

namespace Tests\Feature;

use Tests\TestCase;

class DomainBrandingTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_branding_follows_each_request_host_in_both_languages(): void
    {
        foreach (['en' => '', 'bn' => '/bn'] as $locale => $prefix) {
            foreach ([
                'shikhbo-shikhabo.com' => 'Shikhbo Shikhabo',
                'bdmodeltest.com' => 'Bd ModelTest',
                'www.shikhbo-shikhabo.com' => 'Shikhbo Shikhabo',
                'www.bdmodeltest.com' => 'Bd ModelTest',
            ] as $host => $name) {
                $otherName = $name === 'Bd ModelTest' ? 'Shikhbo Shikhabo' : 'Bd ModelTest';
                $this->get('https://'.$host.$prefix.'/about-us')
                    ->assertOk()
                    ->assertSee('<meta property="og:site_name" content="'.$name.'">', false)
                    ->assertSee('<h2>'.$name.'</h2>', false)
                    ->assertSee('https://'.$host.$prefix.'/about-us')
                    ->assertDontSee($otherName)
                    ->assertDontSee('content=":site_name');

                $home = $this->get('https://'.$host.$prefix.'/')->assertOk();
                $home->assertSee('<meta property="og:site_name" content="'.$name.'">', false)->assertDontSee($otherName);
                $this->assertDoesNotMatchRegularExpression('/(?<!og):site_name/', $home->getContent());

                // The translator caches language files; names must still follow the next host.
                $this->assertStringContainsString($name, __('site.home.seo_title', ['site_name' => site_name()]));
            }
        }
    }

    public function test_unknown_hosts_use_shikhbo_shikhabo(): void
    {
        config(['app.name' => 'Local Learning']);
        $this->get('http://localhost/about-us')->assertOk()->assertSee('<h2>Shikhbo Shikhabo</h2>', false);
        $this->get('https://bdmodeltest.com.example.org/about-us')->assertOk()->assertSee('<h2>Shikhbo Shikhabo</h2>', false);
    }

    public function test_known_domains_work_without_branding_in_the_config_cache(): void
    {
        app('config')->offsetUnset('branding');

        foreach (['bdmodeltest.com', 'www.bdmodeltest.com'] as $host) {
            $this->get('https://'.$host.'/about-us')
                ->assertOk()
                ->assertSee('<h2>Bd ModelTest</h2>', false)
                ->assertDontSee('Shikhbo Shikhabo');
        }
    }
}
