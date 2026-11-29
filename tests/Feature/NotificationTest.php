<?php

use Beebmx\KirbyCourier\Blade;
use Beebmx\KirbyCourier\Notification\Element;
use Beebmx\KirbyCourier\Notification\Message;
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
        $this->message = new Beebmx\KirbyCourier\Mail\Message;
    });

    it('can attach a file as string', function () {
        $this->message->attach(
            attachment('empty.txt')
        );

        expect($this->message)
            ->attachments()
            ->toHaveCount(1);
    });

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

describe('notification', function () {
    beforeEach(function () {
        App();
        $this->message = new Message;
    });

    it('can add a greeting', function () {
        $this->message
            ->greeting('Hello friend!');

        expect($this->message->render()->toHtml())
            ->toContain('Hello friend!');
    });

    it('can add intro lines', function () {
        $this->message
            ->line('My')
            ->line('world');

        expect($this->message->render()->toHtml())
            ->toContain('My', 'world');
    });

    it('can add an action', function () {
        $this->message
            ->action('Send', 'https://example.com');

        expect($this->message->render()->toHtml())
            ->toContain('Send', 'https://example.com');
    });

    it('can add outro lines', function () {
        $this->message
            ->action('Send', 'https://example.com')
            ->line('My')
            ->line('world');

        expect($this->message->render()->toHtml())
            ->toContain('My', 'world');
    });

    it('can add lines and action', function () {
        $this->message
            ->line('My')
            ->action('Send', 'https://example.com')
            ->line('world');

        expect($this->message->render()->toHtml())
            ->toContain('My', 'Send', 'world');
    });

    it('can add a salutation', function () {
        $this->message
            ->salutation('Thank you!');

        expect($this->message->render()->toHtml())
            ->toContain('Thank you!');
    });

    it('display a notification if an action button was set', function () {
        $this->message
            ->action('Send', 'https://example.com');

        expect($this->message->render()->toHtml())
            ->toContain('If you\'re having trouble clicking the button');
    });

    it('can add conditional lines', function () {
        $this->message
            ->lineIf(false, 'My')
            ->lineIf(true, 'world');

        expect($this->message->render()->toHtml())
            ->not->toContain('My')
            ->toContain('world');
    });

    it('can multiple lines', function () {
        $this->message
            ->lines(['My', 'world']);

        expect($this->message->render()->toHtml())
            ->toContain('My', 'world');
    });

    it('can multiple conditional lines', function () {
        $this->message
            ->linesIf(false, ['My', 'world'])
            ->linesIf(true, ['Other', 'space']);

        expect($this->message->render()->toHtml())
            ->not->toContain('My', 'world')
            ->toContain('Other', 'space');
    });

    it('can set success level', function () {
        $this->message
            ->success()
            ->action('Send', 'https://example.com');

        expect($this->message->render()->toHtml())
            ->toContain('button-success');
    });

    it('can set error level', function () {
        $this->message
            ->error()
            ->action('Send', 'https://example.com');

        expect($this->message->render()->toHtml())
            ->toContain('button-error');
    });

    it('can set any level', function () {
        $this->message
            ->level('info')
            ->action('Send', 'https://example.com');

        expect($this->message->render()->toHtml())
            ->toContain('button-primary');
    });

    it('can add a code block', function () {
        $this->message
            ->code('000001');

        expect($this->message->render()->toHtml())
            ->toContain('code-character')
            ->and(substr_count($this->message->render()->toHtml(), 'class="code-character"'))
            ->toBe(6);
    });

    it('renders every code character in its own element', function () {
        $this->message
            ->code('123 4&5');

        $html = $this->message->render()->toHtml();

        expect(substr_count($html, 'class="code-character"'))->toBe(6)
            ->and(substr_count($html, 'class="code-separator"'))->toBe(1)
            ->and($html)->toContain('>&amp;</span>')
            ->not->toContain('&amp;amp;');
    });

    it('keeps the code characters together when the code is copied', function () {
        $this->message
            ->code('123 4&5');

        expect(copiedCode($this->message->render()->toHtml()))
            ->toBe('1234&5');
    });

    it('keeps code HTML within the email line limit without adding copied whitespace', function (bool $blade, string $code) {
        App(blade: $blade);

        $html = (new Message)->code($code)->render()->toHtml();
        preg_match('/class="code-content"[^>]*>(.*?)<\/td>/s', $html, $matches);

        expect(max(array_map('strlen', preg_split('/\R/', $matches[1]))))->toBeLessThanOrEqual(998)
            ->and(copiedCode($html))->toBe(str_replace(' ', '', $code))
            ->and($matches[1])->toContain('border: #cbd5e1 solid 1px;');
    })->with(fn () => Blade::isAvailable() ? [false, true] : [false])
        ->with(['123456', '123 456', '123 4&5']);
});

describe('plain', function () {
    beforeEach(function () {
        App();
        $this->message = new Message;
    });

    it('can add a greeting', function () {
        $this->message
            ->greeting('Hello friend!');

        expect($this->message->renderText()->toHtml())
            ->toContain('Hello friend!')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can add intro lines', function () {
        $this->message
            ->line('My')
            ->line('world');

        expect($this->message->renderText()->toHtml())
            ->toContain('My', 'world')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can add an action', function () {
        $this->message
            ->action('Send', 'https://example.com');

        expect($this->message->renderText()->toHtml())
            ->toContain('Send', 'https://example.com')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can add outro lines', function () {
        $this->message
            ->action('Send', 'https://example.com')
            ->line('My')
            ->line('world');

        expect($this->message->renderText()->toHtml())
            ->toContain('My', 'world')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can add lines and action', function () {
        $this->message
            ->line('My')
            ->action('Send', 'https://example.com')
            ->line('world');

        expect($this->message->renderText()->toHtml())
            ->toContain('My', 'Send', 'world')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can add a salutation', function () {
        $this->message
            ->salutation('Thank you!');

        expect($this->message->renderText()->toHtml())
            ->toContain('Thank you!')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('display a notification if an action button was set', function () {
        $this->message
            ->action('Send', 'https://example.com');

        expect($this->message->renderText()->toHtml())
            ->toContain('If you\'re having trouble clicking the button')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can add conditional lines', function () {
        $this->message
            ->lineIf(false, 'My')
            ->lineIf(true, 'world');

        expect($this->message->renderText()->toHtml())
            ->not->toContain('My')
            ->toContain('world')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can multiple lines', function () {
        $this->message
            ->lines(['My', 'world']);

        expect($this->message->renderText()->toHtml())
            ->toContain('My', 'world')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can multiple conditional lines', function () {
        $this->message
            ->linesIf(false, ['My', 'world'])
            ->linesIf(true, ['Other', 'space']);

        expect($this->message->renderText()->toHtml())
            ->not->toContain('My', 'world')
            ->toContain('Other', 'space')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can set success level', function () {
        $this->message
            ->success()
            ->action('Send', 'https://example.com');

        expect($this->message->renderText()->toHtml())
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can set error level', function () {
        $this->message
            ->error()
            ->action('Send', 'https://example.com');

        expect($this->message->renderText()->toHtml())
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can set any level', function () {
        $this->message
            ->level('info')
            ->action('Send', 'https://example.com');

        expect($this->message->renderText()->toHtml())
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('can add a code block', function () {
        $this->message
            ->code('000001');

        expect($this->message->renderText()->toHtml())
            ->toContain('000001')
            ->not->toContain('html', 'body', 'table', 'tr', 'td');
    });

    it('renders the code as plain text', function () {
        $this->message
            ->code('123 4&5');

        expect($this->message->renderText()->toHtml())
            ->toContain('123 4&5')
            ->not->toContain('&amp;');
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

describe('escaping', function () {
    beforeEach(function () {
        App();
    });

    it('escapes the message values in the html version', function () {
        $html = (new Message)
            ->greeting('<i>Greeting</i>')
            ->line('<img src=x onerror=alert(1)>')
            ->code('<b>123</b>')
            ->action('<b>Action</b>', 'https://example.com')
            ->line('<script>alert(1)</script>')
            ->salutation('<u>Bye</u>')
            ->render()
            ->toHtml();

        expect($html)
            ->not->toContain('<i>Greeting</i>', '<img src=x', '<b>123</b>', '<b>Action</b>', '<script>alert(1)</script>', '<u>Bye</u>')
            ->toContain('&lt;i&gt;Greeting&lt;/i&gt;', '&lt;img src=x onerror=alert(1)&gt;', '&lt;script&gt;alert(1)&lt;/script&gt;');
    });

    it('keeps the markdown in the lines', function () {
        expect((new Message)->line('A **bold** line')->render()->toHtml())
            ->toMatch('/<strong[^>]*>bold<\/strong> line/');
    });

    it('shows the plain values in the text version', function () {
        expect((new Message)->line('Use <b> & "quotes"')->renderText()->toHtml())
            ->toContain('Use <b> & "quotes"')
            ->not->toContain('&lt;', '&amp;', '&quot;');
    });

    it('keeps the urls of the markdown links', function () {
        $message = (new Message)
            ->greeting('Hi [Ana](https://example.com/g?a=1&b=2)')
            ->line('Read the [docs](https://example.com/d?a=1&b=2)')
            ->salutation('See [you](https://example.com/s?a=1&b=2)');

        expect($message->render()->toHtml())
            ->toContain('href="https://example.com/g?a=1&amp;b=2"', 'href="https://example.com/d?a=1&amp;b=2"', 'href="https://example.com/s?a=1&amp;b=2"')
            ->not->toContain('&amp;amp;')
            ->and($message->renderText()->toHtml())
            ->toContain('Hi Ana (https://example.com/g?a=1&b=2)', 'Read the docs (https://example.com/d?a=1&b=2)', 'See you (https://example.com/s?a=1&b=2)');
    });

    it('escapes the action url', function () {
        $html = (new Message)
            ->action('Send', 'https://example.com/?a=1&b=2" onclick="alert(1)')
            ->render()
            ->toHtml();

        expect($html)
            ->not->toMatch('/<a[^>]*\sonclick="/')
            ->toContain('href="https://example.com/?a=1&amp;b=2&quot;');
    });

    it('links the subcopy to the action url only once', function () {
        $html = (new Message)
            ->action('Send', 'https://example.com/?a=1&b=2')
            ->render()
            ->toHtml();

        preg_match_all('/href="([^"]+)"/', $html, $links);

        expect(array_count_values($links[1]))
            ->toHaveKey('https://example.com/?a=1&amp;b=2', 2)
            ->and($html)->not->toContain('&amp;amp;');
    });

    it('escapes the attributes of the button snippet', function () {
        $html = (new Beebmx\KirbyCourier\Mail\Message)
            ->template('button')
            ->data([
                'url' => 'https://example.com/?a=1&b=2" onclick="alert(1)',
                'color' => 'primary" onmouseover="alert(1)',
                'align' => 'center" onfocus="alert(1)',
            ])
            ->render()
            ->toHtml();

        expect($html)
            ->not->toMatch('/\s(onclick|onmouseover|onfocus)="/')
            ->toContain('href="https://example.com/?a=1&amp;b=2&quot;');
    });
});

describe('elements', function () {
    beforeEach(function () {
        App(roots: ['index' => dirname(fixtures('assets'))]);
        $this->banner = site()->homePage()->file('banner.jpg');
    });

    it('adds the elements in the order they are called', function () {
        $message = (new Message)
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

    it('adds an image or details only if the condition is true', function () {
        $message = (new Message)
            ->imageIf(true, $this->banner, caption: 'Shown')
            ->imageIf(false, $this->banner, caption: 'Hidden')
            ->detailsIf(true, ['Order' => '#1234'], title: 'Shown details')
            ->detailsIf(false, ['Order' => '#5678'], title: 'Hidden details');

        expect(array_map(fn ($line) => [$line->type, $line->slot], $message->introLines))->toBe([
            ['image', 'Shown'],
            ['details', 'Shown details'],
        ])
            ->and($message->renderText()->toHtml())
            ->toContain('Shown', '#1234')
            ->not->toContain('Hidden', '#5678');
    });

    it('renders an image', function () {
        $html = (new Message)->image($this->banner, 'Banner', 300, 'https://example.com/shop', 'Our **new** <b>collection</b>', 'right')->render()->toHtml();

        expect($html)
            ->toMatch('/<a href="https:\/\/example\.com\/shop"[^>]*><img src="[^"]+\/banner-600x\.jpg" width="300" alt="Banner"[^>]*margin: 0 0 0 auto;/')
            ->toMatch('/<td class="image-caption" align="right"[^>]*>\s*Our <strong[^>]*>new<\/strong> &lt;b&gt;collection&lt;\/b&gt;/');
    });

    it('renders the details', function () {
        $html = (new Message)->details(site()->homePage()->details()->toStructure(), total: true, title: 'Order <b>summary</b>')->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="details-title" colspan="2"[^>]*>Order &lt;b&gt;summary&lt;\/b&gt;<\/td>/')
            ->toMatch('/<td class="details-label"[^>]*>Order<\/td>/')
            ->toMatch('/<td class="details-label details-total"[^>]*>Total<\/td>/');
    });

    it('renders a divider', function () {
        $html = (new Message)->divider('or', 8)->render()->toHtml();

        expect($html)
            ->toMatch('/<td class="divider-label"[^>]*>or<\/td>/')
            ->and(substr_count($html, 'padding: 8px 0;'))->toBe(2);
    });

    it('renders the elements as text', function () {
        expect((new Message)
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

describe('preheader', function () {
    beforeEach(function () {
        App();
    });

    it('can set a preheader', function () {
        expect((new Message)->preheader('Your order shipped'))
            ->hasPreheader('Your order shipped')
            ->toBeTrue()
            ->and((new Message)->hasPreheader('Your order shipped'))
            ->toBeFalse();
    });

    it('renders the preheader hidden before the content', function () {
        $html = (new Message)->preheader('Your order shipped')->line('Body line')->render()->toHtml();

        expect($html)
            ->toMatch('/<body[^>]*>\s*<div class="preheader" style="[^"]*display: none;[^"]*">Your order shipped/')
            ->and(strpos($html, 'class="preheader"'))
            ->toBeLessThan(strpos($html, 'class="wrapper"'));
    });

    it('renders the preheader as plain text', function () {
        expect((new Message)->preheader('Your **order** <b> & "more"')->render()->toHtml())
            ->toContain('>Your order &lt;b&gt; &amp; "more"')
            ->not->toContain('**', '<strong');
    });

    it('leaves the preheader out of the text version', function () {
        expect((new Message)->preheader('Your order shipped')->line('Body line')->renderText()->toHtml())
            ->toContain('Body line')
            ->not->toContain('Your order shipped');
    });

    it('does not render a preheader without one', function () {
        expect((new Message)->line('Body line')->render()->toHtml())
            ->not->toContain('class="preheader"')
            ->and((new Message)->preheader('  ')->render()->toHtml())
            ->not->toContain('class="preheader"');
    });
});
