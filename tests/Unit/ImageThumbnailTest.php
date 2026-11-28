<?php

use App\Services\ImageThumbnailService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

test('list thumbnail keeps the original photo and writes a smaller jpeg', function () {
    Storage::fake('public');

    $image = imagecreatetruecolor(480, 320);
    $color = imagecolorallocate($image, 20, 80, 160);
    imagefill($image, 0, 0, $color);
    ob_start();
    imagejpeg($image, null, 90);
    $bytes = ob_get_clean();
    imagedestroy($image);

    Storage::disk('public')->put('pilgrims/big.jpg', $bytes);

    $url = app(ImageThumbnailService::class)->url('pilgrims/big.jpg');

    expect($url)->toContain('storage/thumbs/96/pilgrims/big.jpg');
    Storage::disk('public')->assertExists('pilgrims/big.jpg');
    Storage::disk('public')->assertExists('thumbs/96/pilgrims/big.jpg');
    expect(strlen((string) Storage::disk('public')->get('thumbs/96/pilgrims/big.jpg')))
        ->toBeLessThan(strlen((string) $bytes));
});

test('unreadable photo falls back to the original file', function () {
    Storage::fake('public');
    Storage::disk('public')->put('pilgrims/notes.txt', 'not-an-image');

    $url = app(ImageThumbnailService::class)->url('pilgrims/notes.txt');

    expect($url)->toContain('storage/pilgrims/notes.txt')
        ->and(Storage::disk('public')->exists('thumbs/96/pilgrims/notes.jpg'))->toBeFalse();
});

test('deleting a thumbnail leaves the original photo in place', function () {
    Storage::fake('public');
    Storage::disk('public')->put('pilgrims/keep.jpg', 'original');
    Storage::disk('public')->put('thumbs/96/pilgrims/keep.jpg', 'thumb');

    app(ImageThumbnailService::class)->delete('pilgrims/keep.jpg');

    Storage::disk('public')->assertExists('pilgrims/keep.jpg');
    Storage::disk('public')->assertMissing('thumbs/96/pilgrims/keep.jpg');
});
