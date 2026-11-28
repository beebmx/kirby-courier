<?php

use Beebmx\KirbyCourier\Image;

beforeEach(function () {
    App(roots: ['index' => dirname(fixtures('assets'))]);
    $this->banner = site()->homePage()->file('banner.jpg');
});

it('returns null without an image', function () {
    expect(Image::from(null))->toBeNull()
        ->and(Image::from(''))->toBeNull()
        ->and(Image::from(123))->toBeNull()
        ->and(Image::from(site()->homePage()->title()))->toBeNull()
        ->and(Image::from(asset('assets/missing.jpg')))->toBeNull();
});

it('accepts a url string', function () {
    expect(Image::from(' https://example.com/banner.png '))
        ->url->toBe('https://example.com/banner.png')
        ->width->toBeNull()
        ->alt->toBe('');
});

it('shows a url with the given width only', function () {
    expect(Image::from('https://example.com/banner.png', '300', 'Banner'))
        ->width->toBe(300)
        ->alt->toBe('Banner')
        ->and(Image::from('https://example.com/banner.png', 'wide'))
        ->width->toBeNull()
        ->and(Image::from('https://example.com/banner.png', 0))
        ->width->toBeNull();
});

it('resizes a file to twice the given width', function () {
    expect(Image::from($this->banner, 300))
        ->url->toEndWith('/banner-600x.jpg')
        ->width->toBe(300);
});

it('keeps a file without resizing when it is not big enough', function () {
    expect(Image::from($this->banner, 800))
        ->url->toBe($this->banner->url())
        ->width->toBe(800);
});

it('never shows a file wider than it is', function () {
    expect(Image::from($this->banner, 2000))
        ->url->toBe($this->banner->url())
        ->width->toBe(1200);
});

it('is fluid without a width, up to the width of the file', function () {
    expect(Image::from($this->banner))
        ->url->toBe($this->banner->url())
        ->width->toBeNull()
        ->maxWidth->toBe(1200)
        ->and(Image::from($this->banner)->style())->toBe('width: 100%; max-width: 1200px;')
        ->and(Image::from(asset('assets/photo.jpg'))->maxWidth)->toBe(800)
        ->and(Image::from($this->banner->crop(600, 300))->maxWidth)->toBe(600);
});

it('keeps the given width and only shrinks on small screens', function () {
    expect(Image::from($this->banner, 300))
        ->maxWidth->toBeNull()
        ->and(Image::from($this->banner, 300)->style())->toBe('max-width: 100%;')
        ->and(Image::from($this->banner->crop(600, 300), 200)->maxWidth)->toBeNull();
});

it('is fluid for a url without a width', function () {
    expect(Image::from('https://example.com/banner.png'))
        ->width->toBeNull()
        ->maxWidth->toBeNull()
        ->and(Image::from('https://example.com/banner.png')->style())->toBe('width: 100%;')
        ->and(Image::from('https://example.com/banner.png', 100)->style())->toBe('max-width: 100%;');
});

it('uses the alt field of the file', function () {
    expect(Image::from($this->banner))
        ->alt->toBe('Spring collection')
        ->and(Image::from($this->banner, null, 'Custom'))
        ->alt->toBe('Custom')
        ->and(Image::from($this->banner, null, ''))
        ->alt->toBe('');
});

it('accepts a field with a file', function () {
    expect(Image::from(site()->homePage()->logo()))
        ->url->toBe(site()->homePage()->file('more.jpg')->url());
});

it('returns null for a file that is not an image', function () {
    expect(Image::from(site()->homePage()->file('banner.jpg.txt')))->toBeNull();
});

it('accepts an asset', function () {
    expect(Image::from(asset('assets/photo.jpg')))
        ->url->toEndWith('/assets/photo.jpg')
        ->width->toBeNull()
        ->alt->toBe('')
        ->and(Image::from(asset('assets/photo.jpg'), 200))
        ->url->toEndWith('/photo-400x.jpg')
        ->width->toBe(200);
});

it('accepts a version of a file', function () {
    $version = $this->banner->crop(600, 300);

    expect(Image::from($version))
        ->url->toBe($version->url())
        ->width->toBeNull()
        ->maxWidth->toBe(600)
        ->alt->toBe('Spring collection')
        ->and(Image::from($version, 200))
        ->width->toBe(200)
        ->and(Image::from($version, 800))
        ->width->toBe(600)
        ->and(Image::from($this->banner->resize(400)))
        ->maxWidth->toBe(400);
});
