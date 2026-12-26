<?php

namespace Database\Seeders;

use App\Models\Exam;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExamGuideSeeder extends Seeder
{
    // Keys in the source files are editorial references. Only slugs identify server records.
    public function catalog(): array
    {
        $slugs = json_decode(file_get_contents(__DIR__.'/guides/slugs.json'), true, flags: JSON_THROW_ON_ERROR);
        $catalog = [];
        foreach (glob(__DIR__.'/guides/*.txt') as $file) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                [$key, $body] = explode(' ', $line, 2);
                $slug = $slugs[$key] ?? throw new RuntimeException("Unknown guide $key");
                $parts = explode('|', $body);
                $intro = array_shift($parts);
                $terms = $clues = [];
                foreach ($parts as $pair) {
                    [$term, $clue] = explode('=', $pair, 2);
                    $terms[] = trim($term);
                    $clues[] = trim($clue);
                }
                if (isset($catalog[$slug]) || count($parts) !== 5 || !trim($intro)
                    || count(array_unique(array_filter($terms))) !== 5
                    || count(array_unique(array_filter($clues))) !== 5) {
                    throw new RuntimeException("Invalid guide $key");
                }
                $catalog[$slug] = compact('intro', 'terms', 'clues', 'key');
            }
        }
        if (array_keys(array_diff_key(array_flip($slugs), $catalog)) !== ['exam-195']) {
            throw new RuntimeException('Incomplete guide catalog');
        }

        return $catalog;
    }

    public function build(Exam $exam, array $row): array
    {
        ['terms' => $t, 'clues' => $c, 'intro' => $intro, 'key' => $key] = $row;
        $key = (int) $key;
        $samples = [];
        $prompts = [
            "‘$c[0]’ কথাটির সঙ্গে কোনটি মেলে?",
            "‘$t[1]’ এর জন্য সঠিক জোড়াটি বেছে নাও।",
            "কোন বিকল্পটির পরিচয় ‘$c[2]’?",
            "‘$t[3]’ এর পাশে কোনটি লিখবে?",
            "‘$c[4]’ কোনটির সঙ্গে যুক্ত?",
        ];
        foreach ($prompts as $i => $question) {
            $pool = $i % 2 ? $c : $t;
            $answer = $pool[$i];
            $contrast = ($i + 1) % 5;
            unset($pool[($i + 3) % 5]);
            $rank = fn ($option) => hash('sha256', $exam->slug.'|'.$i.'|'.$option);
            usort($pool, fn ($a, $b) => strcmp($rank($a), $rank($b)));
            $options = implode("\n", $pool);
            $explanation = "‘$t[$i]’ — $c[$i]। অন্য বিকল্পটির পার্থক্য দেখো। ‘$t[$contrast]’ — $c[$contrast]।";
            $samples[] = compact('question', 'options', 'answer', 'explanation');
        }
        $tips = match (true) {
            in_array($key, [11,12,13,40,42,19,61,63,66,74,239,302,305]) || $key >= 415 =>
                "প্রথমে উদাহরণের দেওয়া মান ও শর্তগুলো লেখো। ‘$t[0]’ আর ‘$t[1]’ নিয়ে আলাদা দুই লাইনে হিসাব দেখাও। উত্তর দেখার আগে মান বসিয়ে বা উল্টো হিসাব করে মিলিয়ে নাও।",
            ($key >= 136 && $key <= 166) || ($key >= 280 && $key <= 293) =>
                "‘$t[0]’ ও ‘$t[1]’ শিরোনামে দুটি নোট লেখো। প্রতিটির পাশে মূল পাঠ থেকে একটি করে শব্দ বা ঘটনার উল্লেখ রাখো। তারপর বই বন্ধ করে ‘$t[2]’ প্রসঙ্গটি নিজের ভাষায় বোঝাও।",
            $key >= 167 && $key <= 180 =>
                "বইয়ের বাইরে নিজের পছন্দের একটি ছোট অনুচ্ছেদ নাও। ‘$t[0]’ ও ‘$t[1]’ বিষয় দুটি নিয়ে আলাদা উদাহরণ লেখো। এবার একজন সহপাঠীকে উদাহরণ অদলবদল করে দিতে বলো এবং ভুলটি ধরো।",
            ($key >= 214 && $key <= 223) || ($key >= 236 && $key <= 248) || ($key >= 303 && $key <= 324) =>
                "‘$t[0]’ ও ‘$t[1]’ আলাদা করে লিখে দুটির পাশে একটি করে বাস্তব ঘটনা বসাও। কোন তথ্য থেকে ‘$t[2]’ চিনতে পারবে তা এক বাক্যে লেখো। টাকার অঙ্ক, অনুপাত আর শতকরা হার আলাদা রাখো।",
            ($key >= 53 && $key <= 58) || ($key >= 192 && $key <= 213 && !in_array($key,[202,203,204,205,206,207])) || ($key >= 269 && $key <= 273) =>
                "প্রথমে কাজ দেখে নাম বলো। যেমন ‘$c[0]’ থেকে ‘$t[0]’। এবার উল্টো দিক থেকে ‘$t[1]’ ও ‘$t[2]’ কী কাজে লাগে তার দুটি উদাহরণ দাও।",
            default => "‘$t[0]’ আর ‘$t[1]’ পাশাপাশি লেখো। এদের চেনার দুটি সূত্র হলো ‘$c[0]’ ও ‘$c[1]’। এবার বই বন্ধ করে বাকি তিনটির জন্য এমন সূত্র লিখে উত্তর মিলিয়ে দেখো।",
        };
        $faq = [
            ['question' => "‘$t[1]’ ও ‘$t[2]’ কীভাবে আলাদা করে মনে রাখব?", 'answer' => "প্রথমটির সূত্র ‘$c[1]’। দ্বিতীয়টির জন্য মনে রাখো ‘$c[2]’।"],
            ['question' => 'এই পাঠ থেকে কীভাবে নিজে প্রশ্ন বানাব?', 'answer' => "‘$c[3]’ লিখে সঠিক জোড়াটি খুঁজতে বলো। উত্তর ‘$t[3]’। এবার ‘$t[4]’ দিয়ে শুরু করে অন্য দিক থেকে চেষ্টা করো।"],
            ['question' => 'নমুনার বাইরে কী অনুশীলন করব?', 'answer' => "পাঠ্যবই থেকে ‘$t[4]’ নিয়ে নতুন একটি উদাহরণ খুঁজে বের করো। ‘$c[4]’ সূত্রটি সেখানে কীভাবে কাজে লাগে, তার কারণ এক বাক্যে লেখো।"],
            ['question' => 'ভুল হলে কীভাবে আবার যাচাই করব?', 'answer' => 'যে বিকল্পটি বেছে নিয়েছিলে তার সঠিক জোড়া খুঁজে লেখো। পরের দিন ব্যাখ্যা না খুলে প্রশ্নটির উত্তর আবার দাও।'],
        ];
        return ['published' => true, 'intro' => $intro, 'topics' => implode("\n", $t), 'tips' => $tips, 'samples' => $samples, 'faq' => $faq];
    }

    public function run(): void
    {
        $catalog = $this->catalog();
        DB::transaction(function () use ($catalog) {
            $this->call(WordProcessingGuideSeeder::class);
            $exams = Exam::whereHas('questions')->whereNull('study_guide')->get();
            $missing = $exams->pluck('slug')->diff(array_keys($catalog));
            if ($missing->isNotEmpty()) {
                throw new RuntimeException('Unmapped exams: '.$missing->implode(', '));
            }
            foreach ($exams as $exam) {
                $guide = $this->build($exam, $catalog[$exam->slug]);
                Exam::whereKey($exam->id)->whereNull('study_guide')->update(['study_guide' => json_encode($guide, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
            }
            if (Exam::whereHas('questions')->where('study_guide->published', true)->count() !== Exam::whereHas('questions')->count()) {
                throw new RuntimeException('Review unpublished guides before deployment.');
            }
        });
    }
}
