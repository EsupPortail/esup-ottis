<?php

namespace App\Service;

use App\Utils\Logger;
use App\Utils\Paths;

/**
 * EngineLanguageService - Liste des langues cibles reellement prises en
 * charge par le traducteur configure (tables/tokens.json).
 *
 * Interroge l'API du moteur (DeepL /languages ou LibreTranslate /languages),
 * met le resultat en cache 24 h dans le repertoire ephemere (Paths::tmpDir())
 * et offre un repli sur la liste CSV historique (LanguageLoader) si le moteur
 * est injoignable ou non configure.
 */
class EngineLanguageService
{
    /**
     * Duree de validite du cache des langues (24 h) : la liste d'un moteur
     * ne change que quelques fois par an.
     */
    private const CACHE_TTL = 86400;

    private TokenConfigService $tokenConfig;

    /**
     * @var callable|null Injectee en test : function (string $url, array $headers): string
     */
    private $httpGet;

    public function __construct(?TokenConfigService $tokenConfig = null, ?callable $httpGet = null)
    {
        $this->tokenConfig = $tokenConfig ?? new TokenConfigService();
        $this->httpGet = $httpGet;
    }

    /**
     * Langues cibles du traducteur configure.
     *
     * @return array{translator: string, source: string, languages: array<int, array{code: string, name: string}>}
     *         source = 'engine' (liste du moteur, en cache) ou 'fallback' (CSV)
     */
    public function getLanguages(): array
    {
        $translator = $this->resolveTranslator();

        $cacheFile = Paths::tmpDir() . '/EngineLanguages_' . $translator . '.json';
        $cached = $this->readCache($cacheFile);
        if ($cached !== null) {
            return ['translator' => $translator, 'source' => 'engine', 'languages' => $cached];
        }

        $languages = $this->fetchEngineLanguages($translator);
        if ($languages === []) {
            return ['translator' => $translator, 'source' => 'fallback', 'languages' => $this->csvLanguages()];
        }

        $this->writeCache($cacheFile, $languages);
        return ['translator' => $translator, 'source' => 'engine', 'languages' => $languages];
    }

    /**
     * Traducteur effectivement configure, avec repli DEEPLPRO (comme
     * TranslationService::translate).
     */
    private function resolveTranslator(): string
    {
        try {
            $translator = strtoupper(trim($this->tokenConfig->getWhichTranslator()));
        } catch (\RuntimeException $e) {
            $translator = '';
        }
        return $translator !== '' ? $translator : 'DEEPLPRO';
    }

    /**
     * @return array<int, array{code: string, name: string}>
     */
    private function fetchEngineLanguages(string $translator): array
    {
        try {
            if ($translator === 'DEEPLPRO' || $translator === 'DEEPL' || $translator === 'DEEPLFREE') {
                return $this->fetchDeepL($translator);
            }
            if ($translator === 'LIBRETRANSLATE') {
                return $this->fetchLibreTranslate();
            }
        } catch (\Exception $e) {
            Logger::warning('EngineLanguageService: ' . $e->getMessage());
        }
        return [];
    }

    /**
     * GET /v2/languages?type=target : [{language, name, supports_formality}].
     * Les codes regionaux redondants (ex. DE-DE pour DE) sont ecartes.
     *
     * @return array<int, array{code: string, name: string}>
     */
    private function fetchDeepL(string $translator): array
    {
        $apikey = $translator === 'DEEPLFREE'
            ? $this->tokenConfig->getDeepLFreeApiToken()
            : $this->tokenConfig->getDeepLProApiToken();
        if ($apikey === '') {
            throw new \RuntimeException('Aucune cle API DeepL disponible');
        }

        $base = $translator === 'DEEPLFREE' ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
        $body = $this->callHttpGet($base . '/v2/languages?type=target', ['Authorization: DeepL-Auth-Key ' . $apikey]);

        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Reponse DeepL /languages invalide');
        }

        $languages = [];
        foreach ($data as $entry) {
            $code = strtoupper(trim((string) ($entry['language'] ?? '')));
            $name = trim((string) ($entry['name'] ?? ''));
            if ($code === '' || $name === '') {
                continue;
            }
            // DE-DE, ES-ES... : variante regionale identique au code de base
            if (preg_match('/^([A-Z]{2})-\1$/', $code)) {
                continue;
            }
            $languages[] = ['code' => $code, 'name' => $name];
        }
        return $languages;
    }

    /**
     * GET /languages : [{code, name}] (codes minuscules, 'auto' ecarte).
     *
     * @return array<int, array{code: string, name: string}>
     */
    private function fetchLibreTranslate(): array
    {
        $server = rtrim($this->tokenConfig->getLibreTranslateServer(), '/');
        if ($server === '') {
            throw new \RuntimeException('Aucun serveur LibreTranslate configure');
        }

        $body = $this->callHttpGet($server . '/languages', []);
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Reponse LibreTranslate /languages invalide');
        }

        $languages = [];
        foreach ($data as $entry) {
            $code = strtoupper(trim((string) ($entry['code'] ?? '')));
            if ($code === '' || $code === 'AUTO') {
                continue;
            }
            $name = trim((string) ($entry['name'] ?? $code));
            $languages[] = ['code' => $code, 'name' => $name !== '' ? $name : $code];
        }
        return $languages;
    }

    /**
     * Repli : liste CSV historique (meme contenu que les menus actuels).
     *
     * @return array<int, array{code: string, name: string}>
     */
    private function csvLanguages(): array
    {
        $languages = [];
        foreach (LanguageLoader::load() as $code => $lang) {
            $name = trim((string) ($lang['name_vo'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($lang['name_fr'] ?? ''));
            }
            $languages[] = ['code' => $code, 'name' => $name !== '' ? $name : $code];
        }
        return $languages;
    }

    /**
     * Appel HTTP GET : callable injecte en test, sinon curl puis allow_url_fopen.
     *
     * @param array<int, string> $headers
     * @throws \RuntimeException Echec reseau ou code HTTP hors 2xx
     */
    private function callHttpGet(string $url, array $headers): string
    {
        if ($this->httpGet !== null) {
            return (string) ($this->httpGet)($url, $headers);
        }

        if (function_exists('curl_init')) {
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_URL, $url);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_TIMEOUT, 10);
            curl_setopt($curl, CURLOPT_FAILONERROR, false);
            if ($headers !== []) {
                curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
            }
            $result = curl_exec($curl);
            $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            if ($result === false || $httpCode < 200 || $httpCode >= 300) {
                throw new \RuntimeException('Echec HTTP GET ' . $url . ' (code ' . $httpCode . ')');
            }
            return (string) $result;
        }

        if (!ini_get('allow_url_fopen')) {
            throw new \RuntimeException('Ni curl ni allow_url_fopen disponibles');
        }
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => 10,
            ],
        ]);
        $result = @file_get_contents($url, false, $context);
        if ($result === false) {
            throw new \RuntimeException('Echec HTTP GET ' . $url);
        }
        return (string) $result;
    }

    /**
     * @return array<int, array{code: string, name: string}>|null
     */
    private function readCache(string $file): ?array
    {
        if (!file_exists($file)) {
            return null;
        }
        if (time() - (int) filemtime($file) > self::CACHE_TTL) {
            return null;
        }
        $data = json_decode((string) @file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }

    /**
     * @param array<int, array{code: string, name: string}> $languages
     */
    private function writeCache(string $file, array $languages): void
    {
        @file_put_contents($file, json_encode($languages, JSON_UNESCAPED_UNICODE));
    }
}
