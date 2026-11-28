<?php

use Beebmx\KirbyCourier\Mail\Message;
use Kirby\Cms\App;
use Kirby\Email\Email;
use Kirby\Filesystem\File;

describe('basic', function () {
    beforeEach(function () {
        App();
    });

    it('returns an instance of Email when send a message', function () {
        $message = (new Message);

        expect($message->send(true))
            ->toBeInstanceOf(Email::class);
    });

    it('set a email with default from recipent', function () {
        $message = (new Message);

        expect($message->send(true))
            ->from()
            ->toEqual('hello@example.com');
    });

    it('can set from recipent', function () {
        $message = (new Message)
            ->from('john@doe.co');

        expect($message)
            ->hasFrom('john@doe.co')
            ->toBeTrue();
    });

    it('send a email with from recipent', function () {
        $message = (new Message)
            ->from('john@doe.co');

        expect($message->send(true))
            ->from()
            ->toEqual('john@doe.co');
    });

    it('can set single recipent', function () {
        $message = (new Message)
            ->to('john@doe.co');

        expect($message)
            ->hasTo('john@doe.co')
            ->toBeTrue();
    });

    it('can set multiples recipents', function () {
        $message = (new Message)
            ->to('john@doe.co', 'John Doe')
            ->to('jane@doe.co');

        expect($message)
            ->hasTo('john@doe.co')
            ->toBeTrue()
            ->hasTo('jane@doe.co')
            ->toBeTrue();
    });

    it('can set cc recipent', function () {
        $message = (new Message)
            ->to('john@doe.co')
            ->cc('jane@doe.co');

        expect($message)
            ->hasCc('jane@doe.co')
            ->toBeTrue();
    });

    it('can set bcc recipent', function () {
        $message = (new Message)
            ->to('john@doe.co')
            ->bcc('jane@doe.co');

        expect($message)
            ->hasBcc('jane@doe.co')
            ->toBeTrue();
    });

    it('can set replyTo recipent', function () {
        $message = (new Message)
            ->to('john@doe.co')
            ->replyTo('jane@doe.co');

        expect($message)
            ->hasReplyTo('jane@doe.co')
            ->toBeTrue();
    });

    it('can set a subject', function () {
        $message = (new Message)
            ->to('john@doe.co')
            ->subject('My message');

        expect($message)
            ->hasSubject('My message')
            ->toBeTrue();
    });

    it('renders the default template', function () {
        expect((new Message))
            ->render()
            ->toHtml()
            ->toContain('-apple-system');
    });

    it('has footer rights', function () {
        expect((new Message))
            ->render()
            ->toHtml()
            ->toContain('All rights reserved.');
    });

    it('can set a different theme', function () {
        $message = (new Message)
            ->theme('black');

        expect($message)
            ->render()
            ->toHtml()
            ->toContain('color: black');
    });

    it('reset the theme if null is given', function () {
        $message = (new Message)
            ->theme();

        expect($message)
            ->render()
            ->toHtml()
            ->toContain('-apple-system');
    });
});

describe('attachments', function () {
    beforeEach(function () {
        App();
        $this->message = new Message;
    });

    it('can attach a file as string', function () {
        $this->message->attach(
            attachment('empty.txt')
        );

        expect($this->message)
            ->attachments()
            ->toHaveCount(1);
    });

    it('can send an attachment', function () {
        $this->message->attach(
            attachment('empty.txt')
        )->send(true);
    })->throwsNoExceptions();

    it('can determine if an attachment exists with filename', function () {
        $this->message->attach(
            attachment('empty.txt')
        );

        expect($this->message)
            ->hasAttachment('empty.txt')
            ->toBeTrue()
            ->hasAttachment('other.txt')
            ->toBeFalse();
    });

    it('can attach a file', function () {
        $this->message->attach(
            new File(attachment('empty.txt'))
        );

        expect($this->message)
            ->attachments()
            ->toHaveCount(1);
    });

    it('can determine if an attachment exists with file', function () {
        $this->message->attach(
            new File(attachment('empty.txt'))
        );

        expect($this->message)
            ->hasAttachment(new File(attachment('empty.txt')))
            ->toBeTrue()
            ->hasAttachment(new File(attachment('other.txt')))
            ->toBeFalse();
    });

    it('can attach a page file', function () {
        $home = App::instance()->site()->homePage();
        $this->message->attach(
            $home->file('empty.jpg')
        );

        expect($this->message)
            ->attachments()
            ->toHaveCount(1);
    });

    it('can determine if an attachment exists with page file', function () {
        $home = App::instance()->site()->homePage();
        $this->message->attach(
            $home->file('empty.jpg')
        );

        expect($this->message)
            ->hasAttachment($home->file('empty.jpg'))
            ->toBeTrue()
            ->hasAttachment($home->file('more.jpg'))
            ->toBeFalse();
    });

    it('can determine if an attachment exists with a string and file', function () {
        $this->message->attach(
            new File(attachment('empty.txt'))
        );

        expect($this->message)
            ->hasAttachment('empty.txt')
            ->toBeTrue();
    });

    it('can attach files with multiple calls', function () {
        $this->message
            ->attach(attachment('empty.txt'))
            ->attach(attachment('extra.jpg'));

        expect($this->message)
            ->attachments()
            ->toHaveCount(2);
    });

    it('can able to attachMany files', function () {
        $home = App::instance()->site()->homePage();
        $this->message
            ->attachMany([
                attachment('empty.txt'),
                new File(attachment('other.jpg')),
                $home->file('more.jpg'),
            ]);

        expect($this->message)
            ->attachments()
            ->toHaveCount(3);
    });
});

describe('presets', function () {
    beforeEach(function () {
        App(options: [
            'email' => [
                'presets' => [
                    'contact' => [
                        'from' => 'no-reply@supercompany.com',
                        'subject' => 'Thank you for your contact request',
                        'cc' => 'marketing@supercompany.com',
                        'bcc' => 'admin@supercompany.com',
                    ],
                    'marketing' => [
                        'from' => 'marketing@supercompany.com',
                        'fromName' => 'Marketing',
                        'cc' => 'admin@supercompany.com',
                        'replyTo' => 'support@supercompany.com',
                    ],
                ],
            ],
        ]);
        $this->message = new Message;
    });

    it('can set a preset', function () {
        $this->message
            ->preset('contact');

        expect($this->message)
            ->hasPreset()
            ->toBeTrue();
    });

    it('can not be added an invalid preset', function () {
        $this->message
            ->preset('team');

        expect($this->message)
            ->hasPreset()
            ->toBeFalse();
    });

    it('set from value from preset', function () {
        $this->message
            ->preset('contact');

        expect($this->message)
            ->build()
            ->toHaveKey('from', 'no-reply@supercompany.com')
            ->not->toHaveKey('fromName');
    });

    it('set fromName value from preset', function () {
        $this->message
            ->preset('marketing');

        expect($this->message)
            ->build()
            ->toHaveKey('from', 'marketing@supercompany.com')
            ->toHaveKey('fromName', 'Marketing');
    });

    it('set cc value from preset', function () {
        $this->message
            ->preset('contact');

        expect($this->message)
            ->build()
            ->toHaveKey('cc', 'marketing@supercompany.com');
    });

    it('set bcc value from preset', function () {
        $this->message
            ->preset('contact');

        expect($this->message)
            ->build()
            ->toHaveKey('bcc', 'admin@supercompany.com');
    });

    it('set replyTo value from preset', function () {
        $this->message
            ->preset('marketing');

        expect($this->message)
            ->build()
            ->toHaveKey('replyTo', 'support@supercompany.com');
    });

    it('set subject value from preset', function () {
        $this->message
            ->preset('contact');

        expect($this->message)
            ->build()
            ->toHaveKey('subject', 'Thank you for your contact request');
    });
});

describe('mail', function () {
    beforeEach(function () {
        App();
        $this->message = new Message;
    });

    it('can set the a template', function () {
        $this->message
            ->template('simple');

        expect($this->message)
            ->render()
            ->toHtml()
            ->toContain('Simple courier template');
    });

    it('reset the template if null is given', function () {
        $this->message
            ->template();

        expect($this->message)
            ->render()
            ->toHtml()
            ->toContain('Hello Courier');
    });
});

describe('plain', function () {
    beforeEach(function () {
        App();
        $this->message = new Message;
    });

    it('can set the a template', function () {
        $this->message
            ->template('simple');

        expect($this->message)
            ->renderText()
            ->toHtml()
            ->toContain('Simple courier template')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('reset the template if null is given', function () {
        $this->message
            ->template();

        expect($this->message)
            ->renderText()
            ->toHtml()
            ->toContain('Hello Courier')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('renders the text version after the html version', function () {
        expect($this->message->render()->toHtml())
            ->toContain('<table')
            ->and($this->message->renderText()->toHtml())
            ->toContain('Hello Courier')
            ->not->toContain('<table')
            ->and($this->message->render()->toHtml())
            ->toContain('<table');
    });

    it('inherits the font instead of inlining it on every element', function () {
        $html = (new Message)->template('elements')->render()->toHtml();

        expect(substr_count($html, 'font-family: -apple-system'))->toBe(2)
            ->and($html)
            ->toMatch('/<body[^>]*style="[^"]*font-family: -apple-system/')
            ->toMatch('/<table class="wrapper"[^>]*style="[^"]*font-family: -apple-system/')
            ->not->toContain('position: relative', '-premailer-');
    });

    it('sets the font of the cells for outlook without inlining it', function () {
        $html = (new Message)->template('elements')->render()->toHtml();

        expect($html)
            ->toMatch('/<!--\[if mso\]>\s*<style type="text\/css">\s*body, table, td, th, p, a, li, h1, h2, h3, blockquote \{\s*font-family: \'Segoe UI\', Arial, sans-serif !important;/')
            ->not->toMatch('/style="[^"]*font-family: \'Segoe UI\', Arial/');
    });

    it('renders every element as readable text', function () {
        expect($this->message->template('elements')->renderText()->toHtml())->toBe(implode("\n", [
            'Site Title: http://example.com',
            '',
            'Your order',
            '',
            'Visit our site (https://example.com).',
            '',
            'View order: https://example.com/order?a=1&b=2',
            '',
            '> A panel with a link (https://example.com/panel).',
            '',
            'Item  | Price',
            '------|------',
            'Shirt |   $20',
            'Hat   |    $5',
            '',
            '123 456',
            '',
            'Thanks',
            '',
            '---',
            '',
            'Copy this link (https://example.com/copy).',
            '',
            '© '.date('Y').' Site Title. All rights reserved.',
        ]));
    });

    it('renders the markdown of the button in both versions', function () {
        $message = $this->message->template('elements');

        expect($message->render()->toHtml())
            ->toMatch('/rel="noopener"[^>]*>View <strong[^>]*>order<\/strong><\/a>/')
            ->and($message->renderText()->toHtml())
            ->toContain('View order: https://example.com/order?a=1&b=2')
            ->not->toContain('**');
    });

    it('renders the preheader slot of the template', function () {
        $message = $this->message->template('preheader');

        expect($message->render()->toHtml())
            ->toMatch('/<div class="preheader"[^>]*>Preview from the template/')
            ->and($message->renderText()->toHtml())
            ->toContain('Body of the message')
            ->not->toContain('Preview from the template');
    });

    it('sends the html and text versions', function () {
        $email = $this->message->to('john@doe.co')->send(true);

        expect($email->body()->html())
            ->toContain('<table')
            ->and($email->body()->text())
            ->toContain('Hello Courier')
            ->not->toContain('<table');
    });
});

describe('advance', function () {
    it('can update the logo with an asset', function () {
        App(options: [
            'beebmx.courier.logo' => fn () => asset('media/plugins/beebmx/kirby-courier/logo-700.png'),
        ]);

        expect(new Message)
            ->render()
            ->toHtml()
            ->toContain('logo-700.png');
    });

    it('can update the logo with a field', function () {
        App(options: [
            'beebmx.courier.logo' => fn () => site()->homePage()->logo(),
        ]);

        expect(new Message)
            ->render()
            ->toHtml()
            ->toContain('more.jpg');
    });

    it('ignores a field logo without a file', function () {
        App(options: [
            'beebmx.courier.logo' => fn () => site()->title(),
        ]);

        expect(new Message)
            ->logo->toBeNull()
            ->render()->toHtml()->not->toContain('class="logo" alt="Site Title"');
    });

    it('escapes the logo', function () {
        App(options: [
            'beebmx.courier.logo' => 'https://example.com/logo.png" onerror="alert(1)',
        ]);

        expect(new Message)
            ->render()
            ->toHtml()
            ->not->toMatch('/<img[^>]*\sonerror="/');
    });

    it('can update the logo with a string url', function () {
        App(options: [
            'beebmx.courier.logo' => 'media/plugins/beebmx/kirby-courier/logo-500.png',
        ]);

        expect(new Message)
            ->render()
            ->toHtml()
            ->toContain('logo-500.png');
    });
});

describe('button', function () {
    beforeEach(function () {
        App();
    });

    it('renders the color and the outlook padding on the cell', function () {
        $html = (new Message)->template('button')->data(['url' => 'https://example.com', 'color' => 'success', 'align' => 'center'])->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="button-cell button-cell-success" align="center" style="[^"]*mso-padding-alt: 8px 18px;[^"]*background-color: #10b981;/')
            ->toMatch('/<a href="https:\/\/example\.com" class="button button-success"[^>]*style="[^"]*padding: 8px 18px;[^"]*background-color: #10b981;/')
            ->not->toMatch('/class="button button-success"[^>]*style="[^"]*border-(top|right|bottom|left):/');
    });

    it('aligns the button', function () {
        expect((new Message)->template('button')->data(['url' => 'https://example.com', 'color' => 'primary', 'align' => 'right'])->render()->toHtml())
            ->toMatch('/<table class="action" align="right"[^>]*>\s*<tr>\s*<td align="right"/')
            ->and((new Message)->template('button')->data(['url' => 'https://example.com', 'color' => 'primary', 'align' => 'middle'])->render()->toHtml())
            ->toMatch('/<table class="action" align="center"/');
    });

    it('makes the button full width on small screens', function () {
        expect((new Message)->template('button')->data(['url' => 'https://example.com', 'color' => 'primary', 'align' => 'center'])->render()->toHtml())
            ->toMatch('/@media only screen and \(max-width: 500px\) \{\s*\.button-table,\s*\.button \{\s*width: 100% !important;/');
    });

    it('keeps the buttons of the themes created before', function () {
        $html = (new Message)->template('button')->theme('legacy')->data(['url' => 'https://example.com', 'color' => 'primary', 'align' => 'center'])->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="button-cell button-cell-primary" align="center">/')
            ->toMatch('/class="button button-primary"[^>]*style="[^"]*border-left: 18px solid #1e3a8a;/');
    });
});

describe('divider', function () {
    beforeEach(function () {
        App();
    });

    it('renders a line', function () {
        $html = (new Message)->template('divider')->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="divider-content" style="[^"]*padding: 24px 0;[^"]*">\s*<table[^>]*><tr><td class="divider-line" height="1" bgcolor="#e2e8f0" style="[^"]*height: 1px;[^"]*">(&nbsp;|\xC2\xA0)<\/td>/')
            ->not->toContain('divider-label');
    });

    it('renders a line with a label and a custom space', function () {
        $html = (new Message)->template('divider')->data(['label' => '**or**', 'space' => 8])->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="divider-label" valign="middle" style="[^"]*white-space: nowrap;[^"]*"><strong[^>]*>or<\/strong><\/td>/')
            ->and(substr_count($html, 'class="divider-line"'))->toBe(2)
            ->and(substr_count($html, 'padding: 8px 0;'))->toBe(2);
    });

    it('renders the divider as text', function () {
        expect((new Message)->template('divider')->renderText()->toHtml())
            ->toContain("Before the divider\n\n---\n\nAfter the divider")
            ->and((new Message)->template('divider')->data(['label' => 'or'])->renderText()->toHtml())
            ->toContain("Before the divider\n\n--- or ---\n\nAfter the divider");
    });
});

describe('details', function () {
    beforeEach(function () {
        App();
        $this->items = ['Order' => '#1234', 'Customer' => '<b>Ana</b>', 'Tracking' => '[Track it](https://example.com/t?a=1&b=2)', 'Total' => '$30.00'];
    });

    it('renders the details as a table', function () {
        $html = (new Message)->template('details')->data(['items' => $this->items])->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="details-label"[^>]*>Order<\/td>\s*<td class="details-value" align="right"[^>]*>#1234<\/td>/')
            ->toContain('&lt;b&gt;Ana&lt;/b&gt;', 'href="https://example.com/t?a=1&amp;b=2"')
            ->not->toContain('details-total', 'details-title');
    });

    it('renders the title and the total', function () {
        $html = (new Message)->template('details')->data(['items' => $this->items, 'total' => true, 'title' => 'Order **summary**'])->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="details-title" colspan="2"[^>]*>Order <strong[^>]*>summary<\/strong>/')
            ->toMatch('/<td class="details-label details-total"[^>]*>Total<\/td>\s*<td class="details-value details-total" align="right"[^>]*>\$30\.00<\/td>/')
            ->and(substr_count($html, 'details-total'))
            ->toBe(2);
    });

    it('does not render the details without items', function () {
        expect((new Message)->template('details')->render()->toHtml())
            ->toContain('Before the details', 'After the details')
            ->not->toContain('class="details"');
    });

    it('renders the details as text', function () {
        expect((new Message)->template('details')->data(['items' => $this->items, 'total' => true, 'title' => 'Order **summary**'])->renderText()->toHtml())
            ->toContain(implode("\n", [
                'Before the details',
                '',
                'Order summary',
                '',
                'Order:    #1234',
                'Customer: <b>Ana</b>',
                'Tracking: Track it (https://example.com/t?a=1&b=2)',
                'Total:    $30.00',
                '',
                'After the details',
            ]));
    });
});

describe('image', function () {
    beforeEach(function () {
        App(roots: ['index' => dirname(fixtures('assets'))]);
        $this->banner = site()->homePage()->file('banner.jpg');
    });

    it('renders an image from a file', function () {
        $html = (new Message)->template('image')->data(['src' => $this->banner])->render()->toHtml();

        expect($html)
            ->toContain('class="image"')
            ->toMatch('/<img src="[^"]+\/banner\.jpg" alt="Spring collection" class="image-item" style="display: block; width: 100%; max-width: 1200px;[^"]*margin: 0 auto;/')
            ->not->toContain('class="image-caption"', '<a href=');
    });

    it('fills the content with the image by default', function () {
        expect((new Message)->template('image')->data(['src' => $this->banner])->render()->toHtml())
            ->toMatch('/<img src="[^"]+\/banner\.jpg" alt="Spring collection" class="image-item" style="display: block; width: 100%; max-width: 1200px;/')
            ->not->toMatch('/<img [^>]*\swidth="/')
            ->and((new Message)->template('image')->data(['src' => $this->banner, 'width' => 300])->render()->toHtml())
            ->toMatch('/<img [^>]*width="300"[^>]*style="display: block; max-width: 100%;/');
    });

    it('renders an image from a url', function () {
        expect((new Message)->template('image')->data(['src' => 'https://example.com/a.png?b=1&c=2', 'alt' => 'A "banner"'])->render()->toHtml())
            ->toMatch('/<img src="https:\/\/example\.com\/a\.png\?b=1&amp;c=2" alt="A &quot;banner&quot;"/');
    });

    it('renders an image from an asset', function () {
        expect((new Message)->template('image')->data(['src' => asset('assets/photo.jpg'), 'width' => 200])->render()->toHtml())
            ->toMatch('/<img src="[^"]+\/photo-400x\.jpg" width="200"/');
    });

    it('links the image and adds its caption', function () {
        $html = (new Message)->template('image')->data([
            'src' => $this->banner,
            'url' => 'https://example.com/shop',
            'caption' => 'Our **new** collection',
            'align' => 'right',
        ])->render()->toHtml();

        expect($html)
            ->toMatch('/<a href="https:\/\/example\.com\/shop" target="_blank" rel="noopener"[^>]*><img [^>]*margin: 0 0 0 auto;[^>]*><\/a>/')
            ->toMatch('/<td class="image-caption" align="right"[^>]*>\s*Our <strong[^>]*>new<\/strong> collection/');
    });

    it('does not render an image without a source', function () {
        expect((new Message)->template('image')->data(['src' => site()->homePage()->file('banner.jpg.txt')])->render()->toHtml())
            ->toContain('Before the image', 'After the image')
            ->not->toContain('class="image"');
    });

    it('renders absolute urls when the site has no domain', function () {
        App(
            roots: ['index' => dirname(fixtures('assets'))],
            options: ['url' => '/', 'beebmx.courier.url' => 'https://mail.example.com']
        );

        $message = (new Message)->template('image')->data(['src' => site()->homePage()->file('banner.jpg')]);

        expect($message->render()->toHtml())
            ->toMatch('/<img src="https:\/\/mail\.example\.com\/media\/pages\/home\/[^"]+\/banner\.jpg"/')
            ->toMatch('/<a href="https:\/\/mail\.example\.com\/?"/')
            ->toMatch('/<img src="https:\/\/mail\.example\.com\/media\/plugins\/beebmx\/kirby-courier\/logo-400\.png"/')
            ->not->toMatch('/(src|href)="\//')
            ->and($message->renderText()->toHtml())
            ->toStartWith('Site Title: https://mail.example.com');
    });

    it('renders the image as text', function () {
        expect((new Message)->template('image')->data([
            'src' => $this->banner,
            'url' => 'https://example.com/shop',
            'caption' => 'Our **new** collection',
        ])->renderText()->toHtml())
            ->toContain("Before the image\n\nSpring collection (https://example.com/shop)\n\nOur new collection\n\nAfter the image")
            ->and((new Message)->template('image')->data(['src' => $this->banner])->renderText()->toHtml())
            ->toContain("Before the image\n\nSpring collection\n\nAfter the image");
    });
});
