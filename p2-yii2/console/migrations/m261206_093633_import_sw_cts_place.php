<?php

use yii\db\Migration;

class m261206_093633_import_sw_cts_place extends Migration
{
    public function safeUp()
    {
        $table = '{{%cts_place}}';
        if ((new \yii\db\Query())->from($table)->exists($this->db)) {
            throw new \RuntimeException('Place import requires an empty contacts place table.');
        }

        // Reviewed TSV snapshot: country code, country, region, closest, notes, active.
        // "Closest" is a source-reported place, not necessarily a city or residence.
        $source = [
            ['AF', 'Afghanistan', '', 'Baharak', '', 1],
            ['AF', 'Afghanistan', '', 'Faizabad', '', 1],
            ['AF', 'Afghanistan', '', 'Kabul', '', 1],
            ['AF', 'Afghanistan', '', 'Kishm', '', 1],
            ['AF', 'Afghanistan', '', 'Mazar-e Sharif', '', 1],
            ['AF', 'Afghanistan', '', 'Taloqan', '', 1],
            ['AU', 'Australia', 'New South Wales', 'Sydney', '', 1],
            ['AU', 'Australia', 'Queensland', 'Brisbane', '', 1],
            ['AZ', 'Azerbaijan', '', 'Astara', '', 1],
            ['AZ', 'Azerbaijan', '', 'Baku', '', 1],
            ['AZ', 'Azerbaijan', '', 'Barda', '', 1],
            ['AZ', 'Azerbaijan', '', 'Gandja', '', 1],
            ['AZ', 'Azerbaijan', '', 'Mingechaur', '', 1],
            ['AZ', 'Azerbaijan', '', 'Qabala', '', 1],
            ['AZ', 'Azerbaijan', '', 'Sumqayıt', '', 1],
            ['BE', 'Belgium', '', '', '', 1],
            ['CA', 'Canada', '', '', '', 1],
            ['CN', 'China', 'Inner Mongolia', 'Hohhot', 'East Turkestan', 1],
            ['CN', 'China', 'Inner Mongolia', 'Xilinhot', '', 1],
            ['CN', 'China', 'Xinjiang', 'Artux', 'East Turkestan', 1],
            ['CN', 'China', 'Xinjiang', 'Kashi', 'East Turkestan', 1],
            ['CN', 'China', 'Xinjiang', 'Ürümqi', 'East Turkestan', 1],
            ['CN', 'China', '', 'Beijing', '', 1],
            ['DK', 'Denmark', '', '', '', 1],
            ['EE', 'Estonia', '', '', '', 1],
            ['FR', 'France', '', '', '', 1],
            ['DE', 'Germany', '', '', '', 1],
            ['HK', 'Hong Kong', '', '', '', 1],
            ['HU', 'Hungary', '', '', '', 1],
            ['IT', 'Italy', '', '', '', 1],
            ['KZ', 'Kazakhstan', '', 'Akmola', '', 1],
            ['KZ', 'Kazakhstan', '', 'Akshukur', '', 1],
            ['KZ', 'Kazakhstan', '', 'Aktau', '', 1],
            ['KZ', 'Kazakhstan', '', 'Aktobe', '', 1],
            ['KZ', 'Kazakhstan', '', 'Almaty', '', 1],
            ['KZ', 'Kazakhstan', '', 'Aral', '', 1],
            ['KZ', 'Kazakhstan', '', 'Arkalyk', '', 1],
            ['KZ', 'Kazakhstan', '', 'Arys\'', '', 1],
            ['KZ', 'Kazakhstan', '', 'Astana', '', 1],
            ['KZ', 'Kazakhstan', '', 'Atyrau', '', 1],
            ['KZ', 'Kazakhstan', '', 'Ayagoz', '', 1],
            ['KZ', 'Kazakhstan', '', 'Bayseit', '', 1],
            ['KZ', 'Kazakhstan', '', 'Bektobe', '', 1],
            ['KZ', 'Kazakhstan', '', 'Boralday', '', 1],
            ['KZ', 'Kazakhstan', '', 'Charyn', '', 1],
            ['KZ', 'Kazakhstan', '', 'Chilik', '', 1],
            ['KZ', 'Kazakhstan', '', 'Chu', '', 1],
            ['KZ', 'Kazakhstan', '', 'Chulakkurgan', '', 1],
            ['KZ', 'Kazakhstan', '', 'Ekibastuz', '', 1],
            ['KZ', 'Kazakhstan', '', 'Energeticheskiy', '', 1],
            ['KZ', 'Kazakhstan', '', 'Esik', '', 1],
            ['KZ', 'Kazakhstan', '', 'Kandyagash', '', 1],
            ['KZ', 'Kazakhstan', '', 'Karaganda', '', 1],
            ['KZ', 'Kazakhstan', '', 'Kaskelen', '', 1],
            ['KZ', 'Kazakhstan', '', 'Kazalinsk', '', 1],
            ['KZ', 'Kazakhstan', '', 'Kokshetau', '', 1],
            ['KZ', 'Kazakhstan', '', 'Kostanay', '', 1],
            ['KZ', 'Kazakhstan', '', 'Kyzylorda', '', 1],
            ['KZ', 'Kazakhstan', '', 'Myrzakent', '', 1],
            ['KZ', 'Kazakhstan', '', 'Novokazalinsk', '', 1],
            ['KZ', 'Kazakhstan', '', 'Oral', '', 1],
            ['KZ', 'Kazakhstan', '', 'Öskemen', '', 1],
            ['KZ', 'Kazakhstan', '', 'Pavlodar', '', 1],
            ['KZ', 'Kazakhstan', '', 'Pavlodarskaya', '', 1],
            ['KZ', 'Kazakhstan', '', 'Petropavl', '', 1],
            ['KZ', 'Kazakhstan', '', 'Sarkand', '', 1],
            ['KZ', 'Kazakhstan', '', 'Satpayev', '', 1],
            ['KZ', 'Kazakhstan', '', 'Semay', '', 1],
            ['KZ', 'Kazakhstan', '', 'Sergeyevka', '', 1],
            ['KZ', 'Kazakhstan', '', 'Shchuchinsk', '', 1],
            ['KZ', 'Kazakhstan', '', 'Sholakkorgan', '', 1],
            ['KZ', 'Kazakhstan', '', 'Shymkent', '', 1],
            ['KZ', 'Kazakhstan', '', 'Taldykorgan', '', 1],
            ['KZ', 'Kazakhstan', '', 'Taraz', '', 1],
            ['KZ', 'Kazakhstan', '', 'Türkistan', '', 1],
            ['KZ', 'Kazakhstan', '', 'Urkendeu', '', 1],
            ['KZ', 'Kazakhstan', '', 'Ushtobe', '', 1],
            ['KZ', 'Kazakhstan', '', 'Ust\'-Kamenogorskiy', '', 1],
            ['KZ', 'Kazakhstan', '', 'Zaisan', '', 1],
            ['KZ', 'Kazakhstan', '', 'Zhanaozen', '', 1],
            ['KZ', 'Kazakhstan', '', 'Zhanatas', '', 1],
            ['KZ', 'Kazakhstan', '', 'Zharkent', '', 1],
            ['KZ', 'Kazakhstan', '', 'Zhetisay', '', 1],
            ['KZ', 'Kazakhstan', '', 'Zhezkazgan', '', 1],
            ['KZ', 'Kazakhstan', '', 'Zhibek Zholy', '', 1],
            ['KG', 'Kyrgyzstan', 'Batken Region', '', '', 1],
            ['KG', 'Kyrgyzstan', 'Issyk-Kul', '', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Baetov', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Bash-Kaindy', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Bishkek', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Bokonbayevo', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Eski-Nookat', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Isfana', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Jalal-Abad', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Kara-Balta', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Kochkor', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Naryn', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Osh', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Talas', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Toktogul', '', 1],
            ['KG', 'Kyrgyzstan', '', 'Uchar', '', 1],
            ['MN', 'Mongolia', 'Töv Province', '', '', 1],
            ['MN', 'Mongolia', '', 'Altai', '', 1],
            ['MN', 'Mongolia', '', 'Baruunturuun', '', 1],
            ['MN', 'Mongolia', '', 'Batnorov', '', 1],
            ['MN', 'Mongolia', '', 'Bayan-Ulgii', '', 1],
            ['MN', 'Mongolia', '', 'Baynhongor', '', 1],
            ['MN', 'Mongolia', '', 'Choibalsan', '', 1],
            ['MN', 'Mongolia', '', 'Dalandzadgad', '', 1],
            ['MN', 'Mongolia', '', 'Dashbalbar', '', 1],
            ['MN', 'Mongolia', '', 'Hentiy', '', 1],
            ['MN', 'Mongolia', '', 'Hovd', '', 1],
            ['MN', 'Mongolia', '', 'Ölgii', '', 1],
            ['MN', 'Mongolia', '', 'Orkhon', '', 1],
            ['MN', 'Mongolia', '', 'Sain-Shand', '', 1],
            ['MN', 'Mongolia', '', 'Tsetserleg', '', 1],
            ['MN', 'Mongolia', '', 'Ul\'gey', '', 1],
            ['MN', 'Mongolia', '', 'Ulaanbaatar', '', 1],
            ['MN', 'Mongolia', '', 'Ulaangom', '', 1],
            ['NL', 'Netherlands', '', '', '', 1],
            ['NO', 'Norway', '', '', '', 1],
            ['PK', 'Pakistan', '', '', '', 1],
            ['PL', 'Poland', '', '', '', 1],
            ['RU', 'Russia', 'Altai Republic', 'Karakol', '', 1],
            ['RU', 'Russia', 'Bashkortostan', 'Ufa', '', 1],
            ['RU', 'Russia', 'Buryatia', 'Ulan-Ude', '', 1],
            ['RU', 'Russia', 'Chechen Republic', 'Shali', '', 1],
            ['RU', 'Russia', 'Irkutsk Oblast', 'Irkutsk', '', 1],
            ['RU', 'Russia', 'Kabardino-Balkaria', 'Nalchik', '', 1],
            ['RU', 'Russia', 'Kalmykia', '', '', 1],
            ['RU', 'Russia', 'Kamchatskaya Oblast\'', 'Petropavlovskkamchatskiy', '', 1],
            ['RU', 'Russia', 'Republic of Adygea', '', '', 1],
            ['RU', 'Russia', 'Tatarstan', 'Kazan', '', 1],
            ['RU', 'Russia', 'Tuva', 'Kyzyl', '', 1],
            ['RU', 'Russia', 'Yamalo-Nenets Autonomous Okrug', 'Salekhard', '', 1],
            ['RU', 'Russia', '', 'Kaliningrad', '', 1],
            ['RU', 'Russia', '', 'Krasnodar', '', 1],
            ['RU', 'Russia', '', 'Makhachkala', '', 1],
            ['RU', 'Russia', '', 'Moscow', '', 1],
            ['RU', 'Russia', '', 'Tyumen', '', 1],
            ['RU', 'Russia', '', 'Vladivostok', '', 1],
            ['RU', 'Russia', '', 'Yekaterinburg', '', 1],
            ['KR', 'South Korea', '', 'Busan', '', 1],
            ['CH', 'Switzerland', '', '', '', 1],
            ['TJ', 'Tajikistan', 'Gorno-Badakhshan Autonomous Region', '', '', 1],
            ['TJ', 'Tajikistan', 'Sughd', '', '', 1],
            ['TJ', 'Tajikistan', '', 'Dushanbe', '', 1],
            ['TJ', 'Tajikistan', '', 'Istaravshan', '', 1],
            ['TJ', 'Tajikistan', '', 'Kangurt', '', 1],
            ['TJ', 'Tajikistan', '', 'Kanibadam', '', 1],
            ['TJ', 'Tajikistan', '', 'Khorog', '', 1],
            ['TJ', 'Tajikistan', '', 'Khujand', '', 1],
            ['TJ', 'Tajikistan', '', 'Kofarnihon', '', 1],
            ['TJ', 'Tajikistan', '', 'Kulob', '', 1],
            ['TJ', 'Tajikistan', '', 'Murghab', '', 1],
            ['TJ', 'Tajikistan', '', 'Panjakent', '', 1],
            ['TJ', 'Tajikistan', '', 'Rushan', '', 1],
            ['TR', 'Türkiye', 'Kocaeli', 'Gölcük', '', 1],
            ['TR', 'Türkiye', '', 'Alanya', '', 1],
            ['TR', 'Türkiye', '', 'Ankara', '', 1],
            ['TR', 'Türkiye', '', 'Antalya', '', 1],
            ['TR', 'Türkiye', '', 'Bursa', '', 1],
            ['TR', 'Türkiye', '', 'Erzincan', '', 1],
            ['TR', 'Türkiye', '', 'Fatsa', '', 1],
            ['TR', 'Türkiye', '', 'Hakkari', '', 1],
            ['TR', 'Türkiye', '', 'Igdir', '', 1],
            ['TR', 'Türkiye', '', 'Istanbul', '', 1],
            ['TR', 'Türkiye', '', 'Izmir', '', 1],
            ['TR', 'Türkiye', '', 'Kirsehir', '', 1],
            ['TR', 'Türkiye', '', 'Muğla', '', 1],
            ['TR', 'Türkiye', '', 'Sakarya', '', 1],
            ['TR', 'Türkiye', '', 'Sanlıurfa', '', 1],
            ['TR', 'Türkiye', '', 'Tarsus', '', 1],
            ['TR', 'Türkiye', '', 'Trabzon', '', 1],
            ['TM', 'Turkmenistan', '', '', '', 1],
            ['AE', 'UAE', 'Dubai', '', '', 1],
            ['GB', 'UK', '', '', '', 1],
            ['UA', 'Ukraine', 'Crimea', 'Feodosiya', '', 1],
            ['US', 'USA', '', '', '', 1],
            ['UZ', 'Uzbekistan', 'Khorazm', 'Yangiariq', '', 1],
            ['UZ', 'Uzbekistan', 'Qashqadaryo', '', '', 1],
            ['UZ', 'Uzbekistan', '', 'Angren', '', 1],
            ['UZ', 'Uzbekistan', '', 'Bukhara', '', 1],
            ['UZ', 'Uzbekistan', '', 'Chirchik', '', 1],
            ['UZ', 'Uzbekistan', '', 'Fergana', '', 1],
            ['UZ', 'Uzbekistan', '', 'Gulistan', '', 1],
            ['UZ', 'Uzbekistan', '', 'Jizzakh', '', 1],
            ['UZ', 'Uzbekistan', '', 'Khavast', '', 1],
            ['UZ', 'Uzbekistan', '', 'Kokan', '', 1],
            ['UZ', 'Uzbekistan', '', 'Navoi', '', 1],
            ['UZ', 'Uzbekistan', '', 'Qarshi', '', 1],
            ['UZ', 'Uzbekistan', '', 'Samaqand', '', 1],
            ['UZ', 'Uzbekistan', '', 'Shakhrisabz', '', 1],
            ['UZ', 'Uzbekistan', '', 'Tashkent', '', 1],
            ['UZ', 'Uzbekistan', '', 'Urgut', '', 1],
        ];

        $codes = array_unique(array_column($source, 0));
        $available = (new \yii\db\Query())->select('alpha_2')
            ->from('{{%iso_country}}')->where(['alpha_2' => $codes])->column($this->db);
        $missing = array_diff($codes, $available);
        if ($missing) {
            throw new \RuntimeException('Missing ISO country references: ' . implode(', ', $missing));
        }

        $nodes = [];
        foreach ($source as [$code, $country, $region, $closest, $notes, $active]) {
            $countryKey = json_encode([$code]);
            $this->addNode($nodes, $countryKey, $country, 'country', null, $code, '', $active);
            $parentKey = $countryKey;
            if ($region !== '') {
                $parentKey = json_encode([$code, $region]);
                $this->addNode($nodes, $parentKey, $region, 'region', $countryKey, $code, '', $active);
            }
            if ($closest !== '') {
                $key = json_encode([$code, $region, $closest]);
                // Do not classify mixed, unverified source labels as cities.
                $this->addNode($nodes, $key, $closest, 'other', $parentKey, $code, $notes, $active);
            } elseif ($notes !== '') {
                $this->addNode(
                    $nodes, $parentKey, $region !== '' ? $region : $country,
                    $region !== '' ? 'region' : 'country',
                    $region !== '' ? $countryKey : null, $code, $notes, $active
                );
            }
        }

        // Insert countries first, then regions, then unclassified closest places.
        $ids = [];
        foreach (['country', 'region', 'other'] as $kind) {
            foreach ($nodes as $key => $node) {
                if ($node['kind'] !== $kind) {
                    continue;
                }
                $parentKey = $node['parent'];
                unset($node['parent']);
                $node['parent_id'] = $parentKey === null ? null : $ids[$parentKey];
                $this->db->createCommand()->insert($table, $node)->execute();
                $ids[$key] = (int) $this->db->getLastInsertID();
            }
        }
        echo 'Imported ' . count($nodes) . " hierarchical places.\n";
    }

    private function addNode(
        array &$nodes, string $key, string $name, string $kind,
        ?string $parent, string $code, string $notes, int $active
    ): void {
        if (isset($nodes[$key])) {
            if ($nodes[$key]['name'] !== $name || $nodes[$key]['kind'] !== $kind
                || $nodes[$key]['parent'] !== $parent) {
                throw new \RuntimeException('Conflicting place definition: ' . $name);
            }
            $nodes[$key]['is_active'] = max($nodes[$key]['is_active'], $active);
            if ($notes !== '' && $nodes[$key]['notes'] !== $notes) {
                $nodes[$key]['notes'] = $nodes[$key]['notes'] === null
                    ? $notes : $nodes[$key]['notes'] . "\n" . $notes;
            }
            return;
        }
        $nodes[$key] = [
            'name' => $name, 'kind' => $kind, 'parent' => $parent,
            'country_code' => $code, 'notes' => $notes === '' ? null : $notes,
            'is_active' => $active,
        ];
    }

    public function safeDown()
    {
        echo "Place import cannot be reverted automatically; preserve dependent contacts.\n";
        return false;
    }
}
