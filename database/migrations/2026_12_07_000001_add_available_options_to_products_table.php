<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('available_options')->nullable();
        });

        DB::table('products')
            ->select(['id', 'description'])
            ->orderBy('id')
            ->chunk(100, function ($products): void {
                foreach ($products as $product) {
                    $description = (string) $product->description;
                    $options = $this->extractOptions($description);

                    if ($options === []) {
                        continue;
                    }

                    DB::table('products')->where('id', $product->id)->update([
                        'available_options' => json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'description' => $this->withoutOptionsSection($description),
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('products')
            ->select(['id', 'description', 'available_options'])
            ->orderBy('id')
            ->chunk(100, function ($products): void {
                foreach ($products as $product) {
                    $options = json_decode((string) $product->available_options, true);

                    if (! is_array($options) || $options === []) {
                        continue;
                    }

                    $description = $this->withoutOptionsSection((string) $product->description);
                    $items = array_map(
                        fn (string $option) => '<li>'.htmlspecialchars($option, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</li>',
                        array_filter($options, 'is_string'),
                    );

                    if ($items !== []) {
                        DB::table('products')->where('id', $product->id)->update([
                            'description' => rtrim($description)."\n<h4>Available Options</h4>\n<ul>".implode('', $items).'</ul>',
                        ]);
                    }
                }
            });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('available_options');
        });
    }

    /**
     * @return list<string>
     */
    private function extractOptions(string $description): array
    {
        if (! preg_match('/<h([1-6])\b[^>]*>\s*Available\s+Options\s*<\/h\1>\s*<ul\b[^>]*>(.*?)<\/ul>/is', $description, $section)) {
            return [];
        }

        preg_match_all('/<li\b[^>]*>(.*?)<\/li>/is', $section[2], $items);

        return array_values(array_unique(array_filter(array_map(
            fn (string $item) => trim(html_entity_decode(strip_tags($item), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            $items[1],
        ), fn (string $item) => $item !== '')));
    }

    private function withoutOptionsSection(string $description): string
    {
        $clean = preg_replace(
            '/<h([1-6])\b[^>]*>\s*Available\s+Options\s*<\/h\1>\s*<ul\b[^>]*>.*?<\/ul>/is',
            '',
            $description,
            1,
        );

        return trim($clean ?? $description);
    }
};
