<?php

namespace Tests\Unit;

use App\Support\PublicStorageUrl;
use Tests\TestCase;

class TrainingImageUrlTest extends TestCase
{
    public function test_training_images_use_configured_base_and_preserve_external_urls(): void
    {
        config(['filesystems.training_image_url' => 'https://example.com/public/storage/']);

        $expected = 'https://example.com/public/storage/trainings/images/photo.png';
        $this->assertSame($expected, PublicStorageUrl::trainingImage('trainings/images/photo.png'));
        $this->assertSame($expected, PublicStorageUrl::trainingImage('http://localhost/storage/trainings/images/photo.png'));
        $this->assertSame('https://cdn.example.com/photo.png', PublicStorageUrl::trainingImage('https://cdn.example.com/photo.png'));
        $this->assertNull(PublicStorageUrl::trainingImage(null));
    }
}
