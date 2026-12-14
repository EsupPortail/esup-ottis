<?php

/**
 * Tests unitaires pour App\Service\EngineLanguageService
 *
 * Aucun appel reseau : le client HTTP est injecte sous forme de callable.
 * Le cache est ecrit dans Paths::tmpDir() puis nettoye.
 */

namespace OTTIS\Tests\Unit\Service;

use App\Service\EngineLanguageService;
use App\Service\TokenConfigService;
use App\Utils\Paths;
use PHPUnit\Framework\TestCase;

class EngineLanguageServiceTest extends TestCase
{
    private const PREFIX = 'svc-test-englang-';

    private static string $cacheKey = '';

    public static function setUpBeforeClass(): void
    {
        self::$cacheKey = self::PREFIX . bin2hex(random_bytes(3));
    }

    protected function setUp(): void
    {
        // Hermeticite : repartir sans cache residuel (notamment apres un
        // appel reel a l'endpoint depuis un serveur de development)
        foreach (['DEEPLPRO', 'DEEPLFREE', 'LIBRETRANSLATE'] as $translator) {
            @unlink(Paths::tmpDir() . '/EngineLanguages_' . $translator . '.json');
        }
    }

    protected function tearDown(): void
    {
        if (self::$cacheKey !== '') {
            foreach (['DEEPLPRO', 'DEEPLFREE', 'LIBRETRANSLATE'] as $translator) {
                @unlink(Paths::tmpDir() . '/EngineLanguages_' . $translator . '.json');
            }
        }
    }

    /**
     * Service branche sur un faux traducteur DEEPLPRO avec reponse DeepL fixee.
     */
    private function makeService(callable $httpGet, ?TokenConfigService $tokens = null): EngineLanguageService
    {
        return new EngineLanguageService($tokens ?? $this->makeTokens('DEEPLPRO'), $httpGet);
    }

    /**
     * TokenConfigService limite a getWhichTranslator (les cles API restent
     * vides : le service ne les exige que pour construire l'en-tete).
     */
    private function makeTokens(string $translator): TokenConfigService
    {
        $tokens = $this->createStub(TokenConfigService::class);
        $tokens->method('getWhichTranslator')->willReturn($translator);
        $tokens->method('getDeepLProApiToken')->willReturn('test-key');
        $tokens->method('getDeepLFreeApiToken')->willReturn('test-key');
        $tokens->method('getLibreTranslateServer')->willReturn('https://libretranslate.example.org');
        return $tokens;
    }

    public function testDeepLListIsReturnedAndRegionalDuplicatesRemoved(): void
    {
        $body = json_encode([
            ['language' => 'FR', 'name' => 'French'],
            ['language' => 'FR-FR', 'name' => 'French'],
            ['language' => 'FR-CA', 'name' => 'French (Canadian)'],
            ['language' => 'EN-US', 'name' => 'English (American)'],
        ]);

        $seenUrls = [];
        $service = $this->makeService(function (string $url, array $headers) use ($body, &$seenUrls) {
            $seenUrls[] = [$url, $headers];
            return $body;
        });

        $result = $service->getLanguages();

        $this->assertSame('DEEPLPRO', $result['translator']);
        $this->assertSame('engine', $result['source']);
        $this->assertSame(
            [
                ['code' => 'FR', 'name' => 'French'],
                ['code' => 'FR-CA', 'name' => 'French (Canadian)'],
                ['code' => 'EN-US', 'name' => 'English (American)'],
            ],
            $result['languages']
        );
        // Appel DeepL Pro avec type=target et la cle en en-tete
        $this->assertCount(1, $seenUrls);
        $this->assertSame('https://api.deepl.com/v2/languages?type=target', $seenUrls[0][0]);
        $this->assertContains('Authorization: DeepL-Auth-Key test-key', $seenUrls[0][1]);
    }

    public function testDeepLFreeUsesFreeEndpoint(): void
    {
        $body = json_encode([['language' => 'FR', 'name' => 'French']]);
        $seenUrls = [];
        $service = $this->makeService(
            function (string $url, array $headers) use ($body, &$seenUrls) {
                $seenUrls[] = $url;
                return $body;
            },
            $this->makeTokens('DEEPLFREE')
        );

        $result = $service->getLanguages();

        $this->assertSame('DEEPLFREE', $result['translator']);
        $this->assertSame('https://api-free.deepl.com/v2/languages?type=target', $seenUrls[0]);
        $this->assertSame('FR', $result['languages'][0]['code']);
    }

    public function testLibreTranslateListIsNormalized(): void
    {
        $body = json_encode([
            ['code' => 'en', 'name' => 'English'],
            ['code' => 'fr', 'name' => 'French'],
            ['code' => 'auto', 'name' => 'Auto'],
        ]);
        $service = $this->makeService(
            function () use ($body) {
                return $body;
            },
            $this->makeTokens('LIBRETRANSLATE')
        );

        $result = $service->getLanguages();

        $this->assertSame('LIBRETRANSLATE', $result['translator']);
        $this->assertSame(
            [
                ['code' => 'EN', 'name' => 'English'],
                ['code' => 'FR', 'name' => 'French'],
            ],
            $result['languages']
        );
    }

    public function testFallbackToCsvWhenEngineUnreachable(): void
    {
        $service = $this->makeService(function () {
            throw new \RuntimeException('reseau indisponible');
        });

        $result = $service->getLanguages();

        $this->assertSame('fallback', $result['source']);
        $this->assertNotSame([], $result['languages']);
        // La liste CSV contient le francais
        $codes = array_column($result['languages'], 'code');
        $this->assertContains('fr-FR', $codes);
    }

    public function testEngineListIsCachedBetweenCalls(): void
    {
        $calls = 0;
        $body = json_encode([['language' => 'FR', 'name' => 'French']]);
        $service = $this->makeService(function () use ($body, &$calls) {
            $calls++;
            return $body;
        });

        $service->getLanguages();
        $second = $service->getLanguages();

        $this->assertSame(1, $calls, 'le moteur ne doit etre interroge qu une seule fois');
        $this->assertSame('engine', $second['source']);
        $this->assertSame('FR', $second['languages'][0]['code']);
    }

    public function testExpiredCacheTriggersANewEngineCall(): void
    {
        $calls = 0;
        $body = json_encode([['language' => 'FR', 'name' => 'French']]);
        $service = $this->makeService(function () use ($body, &$calls) {
            $calls++;
            return $body;
        });

        $service->getLanguages();
        // Vieillir le fichier de cache au-dela du TTL
        $cacheFile = Paths::tmpDir() . '/EngineLanguages_DEEPLPRO.json';
        $this->assertFileExists($cacheFile);
        touch($cacheFile, time() - 90000);
        $service->getLanguages();

        $this->assertSame(2, $calls);
    }
}
