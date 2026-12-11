<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class ItemFactory extends Factory
{
    public function definition(): array
    {
        $digitalProducts = [
            'Laravel Multi-Vendor Marketplace',
            'Advanced POS System in PHP',
            'React Native E-commerce App',
            'Gym Management System SAAS',
            'Modern Admin Dashboard Template',
            'Creative Agency Portfolio HTML',
            'Cinematic Wedding Intro',
            'Corporate Presentation After Effects',
            'Lo-Fi Chill Hop Beat',
            'Action Game Sound Effects'
        ];
        $productName = fake()->randomElement($digitalProducts);

        $imagesPath = public_path('dummy/images');
        $images = File::exists($imagesPath) ? File::files($imagesPath) : [];
        $randomImage = count($images) > 0
            ? 'dummy/images/' . $images[array_rand($images)]->getFilename()
            : 'default.png';

        $videosPath = public_path('dummy/videos');
        $videos = File::exists($videosPath) ? File::files($videosPath) : [];
        $randomVideo = count($videos) > 0
            ? 'dummy/videos/' . $videos[array_rand($videos)]->getFilename()
            : null;

        $previewType = fake()->boolean(80) ? 'image' : 'video';

        $isFree = fake()->boolean(10);
        $price = $isFree ? 0 : fake()->randomFloat(2, 10, 150);

        return [
            'author_id' => \App\Models\User::where('user_type', 'author')->inRandomOrder()->value('id') ?? 1,
            'category_id' => \App\Models\Category::inRandomOrder()->value('id') ?? 1,
            'sub_category_id' => \App\Models\Admin\SubCategory::inRandomOrder()->value('id') ?? 1,
            'name' => $productName,
            'slug' => Str::slug($productName) . '-' . fake()->numberBetween(1000, 9999),
            'description' => fake()->paragraphs(3, true),
            'thumbnail' => $randomImage,
            'preview_type' => $previewType,
            'preview_image' => $randomImage,
            'preview_video' => $previewType === 'video' ? $randomVideo : null,
            'preview_audio' => null,
            'main_file' => 'dummy/dummy-file.zip',
            'is_main_file_external' => 0,
            'screenshots' => [$randomImage, $randomImage],
            'price' => $price,
            'discount_price' => (!$isFree && fake()->boolean(30)) ? fake()->randomFloat(2, 1, $price - 1) : 0,
            'status' => 'active',
            'is_free' => $isFree ? 1 : 0,
        ];
    }
}
