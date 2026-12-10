<?php
namespace frontend\services;

use common\widgets\SwSubstitution;
use Symfony\Component\Yaml\Yaml;
use yii\helpers\Html;
use yii\helpers\HtmlPurifier;

/** Presentation of authored YAML; deliberately independent of the old modules. */
class SwLetterPresenter
{
    private ?array $circleFolders = null;

    public function richText(string $text): string
    {
        return HtmlPurifier::process(SwSubstitution::applySubstitutions(str_replace('[PR]', '👉', $text)));
    }

    public function sections(string $yaml): array
    {
        $raw = Yaml::parse($yaml) ?? [];
        if (!is_array($raw)) throw new \UnexpectedValueException('Letter content must be a YAML sequence.');
        $sections = [];
        foreach ($raw as $section) {
            if (!is_array($section)) continue;
            $html = '';
            foreach ($section as $key => $entry) {
                foreach (is_array($entry) ? $entry : [$key => $entry] as $type => $text) {
                    if (!is_scalar($text)) continue;
                    $text = $this->richText((string)$text);
                    $html .= match ($type) {
                        'heading' => Html::tag('h4', $text),
                        'lead' => Html::tag('p', $text, ['class' => 'lead']),
                        default => preg_match('/^\s*<(ul|ol|div|blockquote|table|p)\b/i', $text)
                            ? $text : Html::tag('p', $text),
                    };
                }
            }
            $sections[] = $html;
        }
        return $sections;
    }

    /** As in the module: shuffle categories once, then choose an image from each. */
    public function image(\yii\web\AssetBundle $asset, int $index): string
    {
        $folders = glob(\Yii::getAlias($asset->sourcePath) . '/img/*', GLOB_ONLYDIR) ?: [];
        if ($this->circleFolders === null) {
            shuffle($folders);
            $this->circleFolders = $folders;
        }
        $folders = $this->circleFolders;
        $images = $folders ? (glob($folders[$index % count($folders)] . '/*.jpg') ?: []) : [];
        $file = $images ? $images[array_rand($images)] : \Yii::getAlias($asset->sourcePath) . '/img/default.jpg';
        $alt = $images ? 'Central Asian ' . ucwords(str_replace('_', ' ', basename(dirname($file))))
            : 'Central Asian Placeholder Image';
        $relative = substr($file, strlen(\Yii::getAlias($asset->sourcePath)) + 1);
        return Html::img($asset->baseUrl . '/' . $relative, [
            'class' => 'img-fluid rounded-circle', 'alt' => $alt, 'loading' => 'lazy',
        ]);
    }
}
