<?php

declare(strict_types=1);

namespace MageSuite\ExtendedException\Processor;

class ExtraDataProcessor implements \Monolog\Processor\ProcessorInterface
{
    use \MageSuite\ExtendedException\Service\ScopeConfigProvider;

    public const XML_PATH_ADD_EXTRA_DATA_PROCESSOR = 'extended_exception/processors/extra_data_processor';

    public function __construct(
        protected \MageSuite\ExtendedException\Service\RequestDataSanitizer $requestDataSanitizer,
        protected array $extraData = []
    ) {}

    public function __invoke(\Monolog\LogRecord $record): \Monolog\LogRecord
    {
        try {
            if (!$this->isExtraDataProcessorEnabled() || $this->isExcluded($record->message)) {
                return $record;
            }
        } catch (\DomainException) {
            $this->getObjectManager()->get(\Magento\Framework\App\Config\ReinitableConfigInterface::class)->reinit();

            return $record;
        }

        $this->setExtraData($this->collectRequestData());
        $record->extra = $this->appendExtraFields($record->extra);

        return $record;
    }

    public function setExtraData(array $extraData = []): void
    {
        $this->extraData = $extraData;
    }

    public function getExtraData(): array
    {
        return $this->extraData;
    }

    public function addExtraData(array $extraData = []): void
    {
        foreach ($extraData as $key => $data) {
            $this->extraData[$key] = $data;
        }
    }

    public function removeExtraData(array $extraDataKeys = []): void
    {
        foreach ($extraDataKeys as $key) {
            unset($this->extraData[$key]);
        }
    }

    protected function collectRequestData(): array
    {
        return [
            'app_mode' => $this->getAppMode(),
            'get' => $this->requestDataSanitizer->maskSensitiveValues($_GET ?? []),
            'post' => $this->requestDataSanitizer->maskSensitiveValues($_POST ?? []),
            'cookies' => $this->requestDataSanitizer->getCookieNames($_COOKIE ?? []),
            'server' => $this->requestDataSanitizer->filterServerData($_SERVER ?? []),
        ];
    }

    protected function appendExtraFields(array $extra): array
    {
        foreach ($this->extraData as $key => $value) {
            $extra[$key] = $value;
        }

        return $extra;
    }

    protected function isExtraDataProcessorEnabled(): bool
    {
        return (bool)$this->getConfig(self::XML_PATH_ADD_EXTRA_DATA_PROCESSOR);
    }

    protected function isExcluded(string $message): bool
    {
        return $this->isCronLog($message) || $this->isCacheCleanupLog($message);
    }

    protected function isCronLog(string $message): bool
    {
        return stripos($message, 'Cron Job') !== false;
    }

    protected function isCacheCleanupLog(string $message): bool
    {
        return stripos($message, 'cache_clear') !== false;
    }
}
