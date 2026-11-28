<?php

use Beebmx\KirbyCourier\Blade;
use Beebmx\KirbyCourier\Mail\Message as Mail;
use Beebmx\KirbyCourier\Notification\Element;
use Beebmx\KirbyCourier\Notification\Message as Notification;
use Beebmx\KirbyCourier\Parse;
use Kirby\Email\Email;

/*
|--------------------------------------------------------------------------
| Blade
|--------------------------------------------------------------------------
|
| `beebmx/kirby-blade` is optional, so these tests are only registered when
| it's installed (the `blade` job in the GitHub workflow installs it).
| Without it, they don't run and aren't reported as skipped.
|
*/

if (! Blade::isAvailable()) {
    return;
}

pest()->group('blade');

describe('integration', function () {
    it('detects kirby-blade', function () {
        expect(Blade::isAvailable())->toBeTrue();
    });

    it('is enabled by default when kirby-blade is available', function () {
        expect(Blade::isEnabled(App(blade: null)))->toBeTrue();
    });

    it('can be disabled with the kirby-blade bootstrap option', function () {
        expect(Blade::isEnabled(App(blade: false)))->toBeFalse()
            ->and(Blade::isEnabled(App(blade: true)))->toBeTrue();
    });

    it('detects blade templates', function () {
        expect(Blade::isTemplate('courier/mail.blade.php'))->toBeTrue()
            ->and(Blade::isTemplate('courier/mail.php'))->toBeFalse()
            ->and(Blade::isTemplate(null))->toBeFalse();
    });

    it('returns the blade templates', function () {
        expect(Blade::templates())
            ->{'courier/mail'}->toEndWith('templates/courier/mail.blade.php')
            ->{'courier/notification'}->toEndWith('templates/courier/notification.blade.php');
    });

    it('registers the php templates by default', function () {
        expect(require dirname(__DIR__, 2).'/extensions/templates.php')
            ->{'courier/mail'}->toEndWith('templates/courier/mail.php')
            ->{'courier/notification'}->toEndWith('templates/courier/notification.php');
    });

    it('switches to the blade templates from the hook when kirby-blade is enabled', function () {
        expect(App(blade: true)->template('courier/mail')->file())
            ->toEndWith('templates/courier/mail.blade.php')
            ->and(App(blade: true)->template('courier/notification')->file())
            ->toEndWith('templates/courier/notification.blade.php');
    });

    it('keeps the php templates when kirby-blade is disabled', function () {
        expect(App(blade: false)->template('courier/mail')->file())
            ->toEndWith('templates/courier/mail.php')
            ->and(App(blade: false)->template('courier/notification')->file())
            ->toEndWith('templates/courier/notification.php');
    });
});

describe('mail', function () {
    beforeEach(function () {
        App(blade: true);
    });

    it('renders the default blade template', function () {
        expect((new Mail)->render()->toHtml())
            ->toContain('Hello Courier', 'All rights reserved.', '-apple-system', 'button-primary');
    });

    it('renders the default blade template as plain text', function () {
        expect((new Mail)->renderText()->toHtml())
            ->toContain('Hello Courier', 'All rights reserved.')
            ->not->toContain('<html', '<body', '<table', '<td');
    });

    it('renders a custom blade template with data', function () {
        expect((new Mail)->template('blade')->data(['title' => 'Kirby'])->render()->toHtml())
            ->toContain('Blade courier template for: Kirby', 'Blade button', 'https://example.com', 'button-success')
            ->toContain('panel-content', 'Blade panel', '<table', 'Blade row');
    });

    it('renders a custom blade template with data as plain text', function () {
        expect((new Mail)->template('blade')->data(['title' => 'Kirby'])->renderText()->toHtml())
            ->toContain('Blade courier template for: Kirby', 'Blade button', 'Blade panel', 'Blade row')
            ->toContain('Blade button: https://example.com', '> Blade panel', "Content   | Price\n----------|------\nBlade row |  \$100")
            ->not->toContain('<table', 'panel-content');
    });

    it('renders the preheader slot of the template', function () {
        $message = (new Mail)->template('blade-preheader');

        expect($message->render()->toHtml())
            ->toMatch('/<div class="preheader"[^>]*>Preview from the template/')
            ->and($message->renderText()->toHtml())
            ->toContain('Body of the message')
            ->not->toContain('Preview from the template');
    });

    it('inherits the font instead of inlining it on every element', function () {
        $html = (new Mail)->template('blade')->render()->toHtml();

        expect(substr_count($html, 'font-family: -apple-system'))->toBe(2)
            ->and($html)
            ->toMatch('/<body[^>]*style="[^"]*font-family: -apple-system/')
            ->toMatch('/<table class="wrapper"[^>]*style="[^"]*font-family: -apple-system/')
            ->not->toContain('position: relative', '-premailer-');
    });

    it('sets the font of the cells for outlook without inlining it', function () {
        $html = (new Mail)->template('blade')->render()->toHtml();

        expect($html)
            ->toMatch('/<!--\[if mso\]>\s*<style type="text\/css">\s*body, table, td, th, p, a, li, h1, h2, h3, blockquote \{\s*font-family: \'Segoe UI\', Arial, sans-serif !important;/')
            ->not->toMatch('/style="[^"]*font-family: \'Segoe UI\', Arial/');
    });

    it('can switch between html and text components', function () {
        $message = (new Mail)->template('blade');

        expect($message->render()->toHtml())->toContain('<table')
            ->and($message->renderText()->toHtml())->not->toContain('<table')
            ->and($message->render()->toHtml())->toContain('<table');
    });

    it('can change the theme', function () {
        expect((new Mail)->theme('black')->render()->toHtml())
            ->toContain('color: black');
    });

    it('sends a blade message', function () {
        $email = (new Mail)->to('john@doe.co')->send(true);

        expect($email)
            ->toBeInstanceOf(Email::class)
            ->and($email->body()->html())->toContain('Hello Courier')
            ->and($email->body()->text())->toContain('Hello Courier')->not->toContain('<table');
    });
});

describe('notification', function () {
    beforeEach(function () {
        App(blade: true);
    });

    it('renders the default blade notification', function () {
        $message = (new Notification)
            ->greeting('Hello friend!')
            ->line('Intro line')
            ->code('000001')
            ->error()
            ->action('Send', 'https://example.com')
            ->line('Outro line')
            ->salutation('Thank you!');

        expect(copiedCode($message->render()->toHtml()))->toBe('000001')
            ->and($message->render()->toHtml())
            ->toContain(
                'Hello friend!', 'Intro line', '>1</span>', 'code-character', 'button-error',
                'https://example.com', 'Outro line', 'Thank you!', 'If you\'re having trouble clicking the button',
            );
    });

    it('renders the default blade notification as plain text', function () {
        $message = (new Notification)
            ->greeting('Hello friend!')
            ->line('Intro line')
            ->action('Send', 'https://example.com')
            ->salutation('Thank you!');

        expect($message->renderText()->toHtml())
            ->toContain('Hello friend!', 'Intro line', 'Send', 'https://example.com', 'Thank you!')
            ->not->toContain('<html', '<body', '<table', '<td');
    });

    it('links the subcopy to the action url only once', function () {
        $html = (new Notification)
            ->action('Send', 'https://example.com/?a=1&b=2')
            ->render()
            ->toHtml();

        preg_match_all('/href="([^"]+)"/', $html, $links);

        expect(array_count_values($links[1]))
            ->toHaveKey('https://example.com/?a=1&amp;b=2', 2)
            ->and($html)->not->toContain('&amp;amp;');
    });

    it('shows the plain values in the text version', function () {
        expect((new Notification)->line('Use <b> & "quotes"')->renderText()->toHtml())
            ->toContain('Use <b> & "quotes"')
            ->not->toContain('&lt;', '&amp;', '&quot;');
    });

    it('escapes the logo', function () {
        App(blade: true, options: ['beebmx.courier.logo' => 'https://example.com/logo.png" onerror="alert(1)']);

        expect((new Notification)->render()->toHtml())
            ->not->toMatch('/<img[^>]*\sonerror="/');
    });

    it('keeps the urls of the markdown links', function () {
        $message = (new Notification)
            ->greeting('Hi [Ana](https://example.com/g?a=1&b=2)')
            ->line('Read the [docs](https://example.com/d?a=1&b=2)')
            ->salutation('See [you](https://example.com/s?a=1&b=2)');

        expect($message->render()->toHtml())
            ->toContain('href="https://example.com/g?a=1&amp;b=2"', 'href="https://example.com/d?a=1&amp;b=2"', 'href="https://example.com/s?a=1&amp;b=2"')
            ->not->toContain('&amp;amp;')
            ->and($message->renderText()->toHtml())
            ->toContain('Hi Ana (https://example.com/g?a=1&b=2)', 'Read the docs (https://example.com/d?a=1&b=2)', 'See you (https://example.com/s?a=1&b=2)');
    });

    it('escapes the notification lines', function () {
        expect((new Notification)->line('<script>alert(1)</script>')->render()->toHtml())
            ->not->toContain('<script>alert(1)</script>');
    });

    it('renders the preheader', function () {
        $message = (new Notification)->preheader('Your <b> order')->line('Body line');

        expect($message->render()->toHtml())
            ->toMatch('/<body[^>]*>\s*<div class="preheader" style="[^"]*display: none;[^"]*">Your &lt;b&gt; order/')
            ->and($message->renderText()->toHtml())
            ->toContain('Body line')
            ->not->toContain('Your <b> order');
    });

    it('does not render a preheader without one', function () {
        expect((new Notification)->line('Body line')->render()->toHtml())
            ->not->toContain('class="preheader"');
    });
});

describe('button', function () {
    beforeEach(function () {
        App(blade: true);
    });

    it('renders the color and the outlook padding on the cell', function () {
        $html = (new Mail)->template('blade-button')->data(['url' => 'https://example.com', 'color' => 'success', 'align' => 'center'])->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="button-cell button-cell-success" align="center" style="[^"]*mso-padding-alt: 8px 18px;[^"]*background-color: #10b981;/')
            ->toMatch('/<a href="https:\/\/example\.com" class="button button-success"[^>]*style="[^"]*padding: 8px 18px;[^"]*background-color: #10b981;/')
            ->not->toMatch('/class="button button-success"[^>]*style="[^"]*border-(top|right|bottom|left):/');
    });

    it('aligns the button', function () {
        expect((new Mail)->template('blade-button')->data(['url' => 'https://example.com', 'color' => 'primary', 'align' => 'right'])->render()->toHtml())
            ->toMatch('/<table class="action" align="right"[^>]*>\s*<tr>\s*<td align="right"/')
            ->and((new Mail)->template('blade-button')->data(['url' => 'https://example.com', 'color' => 'primary', 'align' => 'middle'])->render()->toHtml())
            ->toMatch('/<table class="action" align="center"/');
    });

    it('makes the button full width on small screens', function () {
        expect((new Mail)->template('blade-button')->data(['url' => 'https://example.com', 'color' => 'primary', 'align' => 'center'])->render()->toHtml())
            ->toMatch('/@media only screen and \(max-width: 500px\) \{\s*\.button-table,\s*\.button \{\s*width: 100% !important;/');
    });

    it('keeps the buttons of the themes created before', function () {
        $html = (new Mail)->template('blade-button')->theme('legacy')->data(['url' => 'https://example.com', 'color' => 'primary', 'align' => 'center'])->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="button-cell button-cell-primary" align="center">/')
            ->toMatch('/class="button button-primary"[^>]*style="[^"]*border-left: 18px solid #1e3a8a;/');
    });
});

describe('divider', function () {
    beforeEach(function () {
        App(blade: true);
    });

    it('renders a line', function () {
        $html = (new Mail)->template('blade-divider')->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="divider-content" style="[^"]*padding: 24px 0;[^"]*">\s*<table[^>]*><tr><td class="divider-line" height="1" bgcolor="#e2e8f0" style="[^"]*height: 1px;[^"]*">(&nbsp;|\xC2\xA0)<\/td>/')
            ->not->toContain('divider-label');
    });

    it('renders a line with a label and a custom space', function () {
        $html = (new Mail)->template('blade-divider')->data(['label' => '**or**', 'space' => 8])->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="divider-label" valign="middle" style="[^"]*white-space: nowrap;[^"]*"><strong[^>]*>or<\/strong><\/td>/')
            ->and(substr_count($html, 'class="divider-line"'))->toBe(2)
            ->and(substr_count($html, 'padding: 8px 0;'))->toBe(2);
    });

    it('renders the divider as text', function () {
        expect((new Mail)->template('blade-divider')->renderText()->toHtml())
            ->toContain("Before the divider\n\n---\n\nAfter the divider")
            ->and((new Mail)->template('blade-divider')->data(['label' => 'or'])->renderText()->toHtml())
            ->toContain("Before the divider\n\n--- or ---\n\nAfter the divider");
    });
});

describe('details', function () {
    beforeEach(function () {
        App(blade: true);
        $this->items = ['Order' => '#1234', 'Customer' => '<b>Ana</b>', 'Total' => '$30.00'];
    });

    it('renders the details as a table', function () {
        expect((new Mail)->template('blade-details')->data(['items' => $this->items, 'total' => true, 'title' => 'Order **summary**'])->render()->toHtml())
            ->toMatch('/<td class="details-title" colspan="2"[^>]*>Order <strong[^>]*>summary<\/strong>/')
            ->toMatch('/<td class="details-label"[^>]*>Order<\/td>\s*<td class="details-value" align="right"[^>]*>#1234<\/td>/')
            ->toMatch('/<td class="details-label details-total"[^>]*>Total<\/td>/')
            ->toContain('&lt;b&gt;Ana&lt;/b&gt;');
    });

    it('renders the details from a structure field', function () {
        expect((new Mail)->template('blade-details')->data(['items' => site()->homePage()->details()->toStructure()])->render()->toHtml())
            ->toMatch('/<td class="details-label"[^>]*>Order<\/td>\s*<td class="details-value" align="right"[^>]*>#1234<\/td>/');
    });

    it('does not render the details without items', function () {
        expect((new Mail)->template('blade-details')->render()->toHtml())
            ->toContain('Before the details', 'After the details')
            ->not->toContain('class="details"');
    });

    it('renders the details as text', function () {
        expect((new Mail)->template('blade-details')->data(['items' => $this->items, 'title' => 'Order **summary**'])->renderText()->toHtml())
            ->toContain("Before the details\n\nOrder summary\n\nOrder:    #1234\nCustomer: <b>Ana</b>\nTotal:    $30.00\n\nAfter the details");
    });
});

describe('image', function () {
    beforeEach(function () {
        App(blade: true, roots: ['index' => dirname(fixtures('assets'))]);
        $this->banner = site()->homePage()->file('banner.jpg');
    });

    it('renders an image from a file', function () {
        expect((new Mail)->template('blade-image')->data(['src' => $this->banner])->render()->toHtml())
            ->toMatch('/<img src="[^"]+\/banner\.jpg" alt="Spring collection" class="image-item" style="display: block; width: 100%; max-width: 1200px;[^"]*margin: 0 auto;/')
            ->not->toContain('class="image-caption"', '<a href=');
    });

    it('fills the content with the image by default', function () {
        expect((new Mail)->template('blade-image')->data(['src' => $this->banner])->render()->toHtml())
            ->toMatch('/<img src="[^"]+\/banner\.jpg" alt="Spring collection" class="image-item" style="display: block; width: 100%; max-width: 1200px;/')
            ->not->toMatch('/<img [^>]*\swidth="/')
            ->and((new Mail)->template('blade-image')->data(['src' => $this->banner, 'width' => 300])->render()->toHtml())
            ->toMatch('/<img [^>]*width="300"[^>]*style="display: block; max-width: 100%;/');
    });

    it('renders an image from a url and an asset', function () {
        expect((new Mail)->template('blade-image')->data(['src' => 'https://example.com/a.png?b=1&c=2', 'alt' => 'A "banner"'])->render()->toHtml())
            ->toMatch('/<img src="https:\/\/example\.com\/a\.png\?b=1&amp;c=2" alt="A &quot;banner&quot;"/')
            ->and((new Mail)->template('blade-image')->data(['src' => asset('assets/photo.jpg'), 'width' => 200])->render()->toHtml())
            ->toMatch('/<img src="[^"]+\/photo-400x\.jpg" width="200"/');
    });

    it('links the image and adds its caption', function () {
        expect((new Mail)->template('blade-image')->data([
            'src' => $this->banner,
            'url' => 'https://example.com/shop',
            'caption' => 'Our **new** collection',
            'align' => 'right',
        ])->render()->toHtml())
            ->toMatch('/<a href="https:\/\/example\.com\/shop" target="_blank" rel="noopener"[^>]*><img [^>]*margin: 0 0 0 auto;[^>]*><\/a>/')
            ->toMatch('/<td class="image-caption" align="right"[^>]*>\s*Our <strong[^>]*>new<\/strong> collection/');
    });

    it('does not render an image without a source', function () {
        expect((new Mail)->template('blade-image')->render()->toHtml())
            ->toContain('Before the image', 'After the image')
            ->not->toContain('class="image"');
    });

    it('renders absolute urls when the site has no domain', function () {
        App(
            blade: true,
            roots: ['index' => dirname(fixtures('assets'))],
            options: ['url' => '/', 'beebmx.courier.url' => 'https://mail.example.com']
        );

        $message = (new Mail)->template('blade-image')->data(['src' => site()->homePage()->file('banner.jpg')]);

        expect($message->render()->toHtml())
            ->toMatch('/<img src="https:\/\/mail\.example\.com\/media\/pages\/home\/[^"]+\/banner\.jpg"/')
            ->toMatch('/<a href="https:\/\/mail\.example\.com\/?"/')
            ->toMatch('/<img src="https:\/\/mail\.example\.com\/media\/plugins\/beebmx\/kirby-courier\/logo-400\.png"/')
            ->not->toMatch('/(src|href)="\//')
            ->and($message->renderText()->toHtml())
            ->toStartWith('Site Title: https://mail.example.com');
    });

    it('renders the image as text', function () {
        expect((new Mail)->template('blade-image')->data([
            'src' => $this->banner,
            'url' => 'https://example.com/shop',
            'caption' => 'Our **new** collection',
        ])->renderText()->toHtml())
            ->toContain("Before the image\n\nSpring collection (https://example.com/shop)\n\nOur new collection\n\nAfter the image");
    });
});

describe('elements', function () {
    beforeEach(function () {
        App(blade: true, roots: ['index' => dirname(fixtures('assets'))]);
        $this->banner = site()->homePage()->file('banner.jpg');
    });

    it('adds the elements in the order they are called', function () {
        $message = (new Notification)
            ->line('First line')
            ->image($this->banner)
            ->details(['Order' => '#1234'])
            ->code('123 456')
            ->action('Track order', 'https://example.com/t')
            ->divider()
            ->line('Last line');

        expect($message->introLines)->toHaveCount(3)
            ->and($message->introLines[1])->toBeInstanceOf(Element::class)
            ->and($message->introLines[1]->type)->toBe('image')
            ->and($message->outroLines)->toHaveCount(2)
            ->and($message->outroLines[0]->type)->toBe('divider');

        preg_match_all('/class="(image|details|code|action|divider)"/', $message->render()->toHtml(), $matches);

        expect($matches[1])->toBe(['image', 'details', 'code', 'action', 'divider']);
    });

    it('renders an image', function () {
        $html = (new Notification)->image($this->banner, 'Banner', 300, 'https://example.com/shop', 'Our **new** <b>collection</b>', 'right')->render()->toHtml();

        expect($html)
            ->toMatch('/<a href="https:\/\/example\.com\/shop"[^>]*><img src="[^"]+\/banner-600x\.jpg" width="300" alt="Banner"[^>]*margin: 0 0 0 auto;/')
            ->toMatch('/<td class="image-caption" align="right"[^>]*>\s*Our <strong[^>]*>new<\/strong> &lt;b&gt;collection&lt;\/b&gt;/');
    });

    it('renders the details', function () {
        $html = (new Notification)->details(site()->homePage()->details()->toStructure(), total: true, title: 'Order <b>summary</b>')->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="details-title" colspan="2"[^>]*>Order &lt;b&gt;summary&lt;\/b&gt;<\/td>/')
            ->toMatch('/<td class="details-label"[^>]*>Order<\/td>/')
            ->toMatch('/<td class="details-label details-total"[^>]*>Total<\/td>/');
    });

    it('renders a divider', function () {
        $html = (new Notification)->divider('or', 8)->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="divider-label"[^>]*>or<\/td>/')
            ->and(substr_count($html, 'padding: 8px 0;'))->toBe(2);
    });

    it('renders the elements as text', function () {
        expect((new Notification)
            ->line('First line')
            ->image($this->banner, url: 'https://example.com/shop', caption: 'Our collection')
            ->details(['Order' => '#1234', 'Total' => '$30.00'], title: 'Order summary')
            ->divider('or')
            ->line('Last line')
            ->renderText()
            ->toHtml())
            ->toContain(implode("\n", [
                'First line',
                '',
                'Spring collection (https://example.com/shop)',
                '',
                'Our collection',
                '',
                'Order summary',
                '',
                'Order: #1234',
                'Total: $30.00',
                '',
                '--- or ---',
                '',
                'Last line',
            ]));
    });
});

describe('php templates', function () {
    it('keeps rendering php templates while kirby-blade is enabled', function () {
        App(blade: true);

        expect((new Parse('simple'))->render()->toHtml())
            ->toContain('Simple courier template')
            ->and((new Parse('simple'))->renderText()->toHtml())
            ->toContain('Simple courier template')
            ->not->toContain('<table');
    });
});
