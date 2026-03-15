<?php

namespace App\Services\Parsers;

use App\Contracts\FlightParserInterface;
use App\Services\HttpClientService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

abstract class BasePuppeteerParser implements FlightParserInterface
{
    protected HttpClientService $http;
    protected string $parserScript;
    protected int $timeout = 60;

    public function __construct(HttpClientService $http)
    {
        $this->http = $http;
        $this->parserScript = $this->getScriptPath();
    }

    /**
     * Путь к JS-скрипту Puppeteer
     */
    abstract protected function getScriptPath(): string;

    /**
     * Аргументы для скрипта
     */
    abstract protected function getScriptArgs(array $params): array;

    /**
     * Парсинг ответа от Node.js скрипта
     */
    abstract protected function parseOutput(string $output, array $params): array;

    /**
     * Fallback через Puppeteer если HTTP не работает
     */
    protected function runPuppeteer(array $params): array
    {
        $scriptPath = base_path($this->parserScript);
        
        if (!file_exists($scriptPath)) {
            Log::error("Puppeteer script not found: {$scriptPath}");
            return [];
        }

        $args = array_merge([$scriptPath], $this->getScriptArgs($params));
        $process = new Process(['node', ...$args]);
        $process->setTimeout($this->timeout);

        try {
            $process->run();

            if (!$process->isSuccessful()) {
                Log::error("Puppeteer failed", [
                    'error' => $process->getErrorOutput(),
                    'script' => $this->parserScript
                ]);
                return [];
            }

            $output = $process->getOutput();
            return $this->parseOutput($output, $params);

        } catch (\Exception $e) {
            Log::error("Puppeteer exception", [
                'error' => $e->getMessage(),
                'script' => $this->parserScript
            ]);
            return [];
        }
    }
}
