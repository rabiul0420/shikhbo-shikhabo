<?php

namespace Tests\Feature;

use App\Models\Exam;
use Database\Seeders\ExamGuideSeeder;
use Tests\TestCase;

class ExamGuideCatalogTest extends TestCase
{
    public function test_catalog_contains_distinct_guides_with_consistent_answers(): void
    {
        $seeder = new ExamGuideSeeder;
        $catalog = $seeder->catalog();
        $this->assertCount(329, $catalog);
        $this->assertCount(count($catalog), array_unique(array_column($catalog, 'intro')));
        $this->assertArrayNotHasKey('exam-195', $catalog);

        foreach ($catalog as $slug => $row) {
            $exam = new Exam(['slug' => $slug]);
            $guide = $seeder->build($exam, $row);
            $this->assertTrue($guide['published'], $slug);
            $this->assertCount(4, $guide['faq'], $slug);
            $this->assertCount(5, array_unique(array_column($guide['samples'], 'question')), $slug);
            foreach ($guide['samples'] as $sample) {
                $options = explode("\n", $sample['options']);
                $this->assertCount(4, array_unique($options), $slug);
                $this->assertContains($sample['answer'], $options, $slug);
                $this->assertNotEmpty($sample['explanation'], $slug);
            }
        }
    }
}
