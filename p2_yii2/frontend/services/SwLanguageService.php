<?php
namespace frontend\services;
use frontend\models\SwLanguage;

class SwLanguageService
{
    public function getDefaultLanguageCode(): string
    {
        return \Yii::$app->params['swDefaultLanguage'] ?? 'en';
    }

    public function findActiveLanguageByCode(string $code): ?SwLanguage
    {
        return SwLanguage::find()->where(['is_active' => 1, 'code' => strtolower($code)])->one();
    }

    public function mapLegacyCode(string $code): ?string
    {
        return SwLanguage::find()->select('code')->where(['is_active' => 1])
            ->andWhere('LOWER([[legacy_code]]) = :code', [':code' => strtolower($code)])->scalar() ?: null;
    }

    public function resolveRequestedLanguage(?string $segment): array
    {
        $code = $segment ?? $this->getDefaultLanguageCode();
        $language = $this->findActiveLanguageByCode($code);
        if ($language === null && ($mapped = $this->mapLegacyCode($code)) !== null) {
            $language = $this->findActiveLanguageByCode($mapped);
        }
        return [$language, $language !== null && $segment !== null && $segment !== $language->code];
    }
}
