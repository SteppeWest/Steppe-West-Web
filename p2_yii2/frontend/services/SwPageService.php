<?php
namespace frontend\services;
use frontend\models\SwPage;
use frontend\models\SwPageTranslation;
use yii\db\Query;

class SwPageService
{
    public function findHomePage(): ?SwPage
    {
        return SwPage::find()->where(['is_home' => 1, 'is_active' => 1])->one();
    }

    public function findActivePageBySlug(string $slug): ?SwPage
    {
        $id = (new Query())->select('page_id')->from('{{%page_route}}')
            ->where(['slug' => $slug, 'is_active' => 1])->scalar();
        return $id === false ? null : SwPage::findOne(['id' => $id, 'is_active' => 1]);
    }

    public function primarySlug(int $pageId): ?string
    {
        return (new Query())->select('slug')->from('{{%page_route}}')
            ->where(['page_id' => $pageId, 'is_active' => 1, 'is_primary' => 1])->scalar() ?: null;
    }

    public function findPageTranslation(int $pageId, int $languageId): ?SwPageTranslation
    {
        return SwPageTranslation::findOne(['page_id' => $pageId, 'language_id' => $languageId, 'status' => 'published']);
    }

    public function findFaqsForPage(int $pageId, int $languageId): array
    {
        return (new Query())->select(['t.*'])->from(['t' => '{{%faq_translation}}'])
            ->innerJoin(['f' => '{{%faq_item}}'], '[[f.id]] = [[t.faq_item_id]]')
            ->where(['f.page_id' => $pageId, 'f.is_active' => 1, 't.language_id' => $languageId])
            ->orderBy(['f.sort_order' => SORT_ASC, 'f.id' => SORT_ASC])->all();
    }

    public function languagesForPage(int $pageId): array
    {
        return (new Query())->select(['l.*'])->from(['l' => '{{%language}}'])
            ->innerJoin(['t' => '{{%page_translation}}'], '[[l.id]] = [[t.language_id]]')
            ->where(['t.page_id' => $pageId, 't.status' => 'published', 'l.is_active' => 1])
            ->orderBy(['l.menu_position' => SORT_ASC, 'l.id' => SORT_ASC])->all();
    }

    public function path(SwPage $page, ?string $languageCode = null): string
    {
        $slug = $page->is_home ? '' : $this->primarySlug((int)$page->id);
        if ($slug === null) throw new \yii\web\NotFoundHttpException('Page route not found.');
        return '/' . implode('/', array_filter([$slug, $languageCode], static fn($v) => $v !== null && $v !== ''));
    }
}
