<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;

class LiveCsrfTest extends WebTestCase
{
    private const CSRF_ERROR = 'The CSRF token is invalid';

    /** What csrf_protection_controller.js does on a full submit: double-submit cookie + random token */
    private function fullSubmitInvalid(KernelBrowser $client, string $uri = '/'): void
    {
        $token = base64_encode(random_bytes(18));
        $client->getCookieJar()->set(new Cookie('csrf-token_'.$token, 'csrf-token'));
        $client->request('POST', $uri, ['registration' => ['name' => '', '_token' => $token]], [], [
            'HTTP_SEC_FETCH_SITE' => 'same-origin',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringNotContainsString(self::CSRF_ERROR, $client->getResponse()->getContent());
        // the response clears the cookie, as the browser would
        $client->getCookieJar()->expire('csrf-token_'.$token);
    }

    /** What live_controller.js sends on a model change (component method "post", the default) */
    private function liveReRender(KernelBrowser $client, Crawler $crawler, string $method = 'POST', array $updated = [], ?string $action = null): string
    {
        $root = $crawler->filter('[data-controller~="live"]');
        $props = json_decode($root->attr('data-live-props-value'), true);
        self::assertSame('csrf-token', $props['registration']['_token']);
        $url = $root->attr('data-live-url-value');
        $updated += ['registration.plan' => 'pro'];
        $server = [
            'HTTP_ACCEPT' => 'application/vnd.live-component+html',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            'HTTP_SEC_FETCH_SITE' => 'same-origin',
        ];

        if ('GET' === $method) {
            $client->request('GET', $url.'?'.http_build_query(['props' => json_encode($props), 'updated' => json_encode($updated)]), [], [], $server);
        } else {
            $client->request('POST', $url.($action ? '/'.$action : ''), ['data' => json_encode(['props' => $props, 'updated' => $updated] + ($action ? ['args' => []] : []))], [], $server);
        }

        return $client->getResponse()->getContent();
    }

    public function testReRenderAfterFullPostFailsCsrf(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');
        $this->fullSubmitInvalid($client);

        $html = $this->liveReRender($client, $client->getCrawler());

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('This value should not be blank', $html);
        self::assertStringContainsString(self::CSRF_ERROR, $html, 'BUG reproduced if this passes');
    }

    public function testGetReRenderAfterFullPostPasses(): void
    {
        $client = static::createClient();
        $client->request('GET', '/?c=RegistrationFormGet');
        $this->fullSubmitInvalid($client, '/?c=RegistrationFormGet');

        $html = $this->liveReRender($client, $client->getCrawler(), 'GET');

        self::assertResponseStatusCodeSame(422); // still invalid (name blank), but no CSRF error
        self::assertStringContainsString('This value should not be blank', $html);
        self::assertStringNotContainsString(self::CSRF_ERROR, $html);
    }

    public function testReRenderWithoutPriorFullPostPasses(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        // isValidated forced so that root form errors (CSRF) would not be cleared
        $html = $this->liveReRender($client, $crawler, 'POST', ['isValidated' => true]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('This value should not be blank', $html);
        self::assertStringNotContainsString(self::CSRF_ERROR, $html);
    }

    /** Live re-render first (stores "origin" bits), then a full POST: still fine */
    public function testFullPostAfterReRenderPasses(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');
        $this->liveReRender($client, $crawler);
        $this->fullSubmitInvalid($client);
    }

    public function testLiveActionAfterFullPostFailsCsrf(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');
        $this->fullSubmitInvalid($client);

        $html = $this->liveReRender($client, $client->getCrawler(), 'POST', ['registration.name' => 'Simon'], 'save');

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString(self::CSRF_ERROR, $html, 'BUG reproduced if this passes');
    }
}
