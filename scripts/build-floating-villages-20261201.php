<?php
/**
 * Ha Long Bay floating villages (2026-12-01): builds the CMS fields of the NEW article (7 languages) from the approved
 * Markdown in database/data/floating-villages-20261201 and writes floating-villages-20261201.json + <lang>.html for
 * review. Local only (league/commonmark from vendor, no app boot).
 *
 *   php scripts/build-floating-villages-20261201.php
 *
 * Kept from the Markdown: wording, structure, FAQ and sources. Technical changes only (listed in the SEO audit):
 *   - H1 -> title, italic deck -> lead, rest -> content;
 *   - every internal link mapped to a verified localized URL (the Markdown uses English URLs for all languages);
 *     Green Ruby 1, Tien Ong Cave and the pearl farm in the visit paragraph linked to their pages (text unchanged);
 *   - five photographs inserted as <figure> after fixed sections (the 12 H2 sections are identical in every language,
 *     checked), each with a localized caption, alt text, author, licence link and "resized" note; the cover photo is
 *     credited in image_credit and in a closing photo-credits line with links;
 *   - external links open in a new tab (rel="noreferrer noopener"), as elsewhere in the journal;
 *   - VI: the reader is addressed as "bạn" (the draft's "Anh có thể" read as "older brother"), as on the rest of /vi.
 */

use League\CommonMark\GithubFlavoredMarkdownConverter;

$root = __DIR__ . '/..';
require $root . '/vendor/autoload.php';
$dir = $root . '/database/data/floating-villages-20261201';
const SITE = 'https://greenrubycruises.com';
const UP = '/upload/2026/12/01/';
const CUA_VAN_PHOTO = '/upload/2026/10/24/cua-van-floating-village-ha-long-bay.jpg'; // already on production (Cua Van page)

// Photographs: file, size, author link, licence (null = public domain), source page.
$photos = [
    'hero' => ['file' => UP . 'halong-bay-floating-fishing-village-2011.jpg', 'w' => 1920, 'h' => 1280, 'resized' => true, 'author' => 'Andrea Schaffer',
        'page' => 'https://commons.wikimedia.org/wiki/File:Floating_fishing_village,_Halong_Bay_(5678820807).jpg', 'license' => ['CC BY 2.0', 'https://creativecommons.org/licenses/by/2.0/']],
    'postcard' => ['file' => UP . 'halong-bay-sampan-postcard-c1900.jpg', 'w' => 1600, 'h' => 1042, 'resized' => true, 'author' => 'New York Public Library',
        'page' => 'https://commons.wikimedia.org/wiki/File:Tonkin._Baie_d%27Along_-_Le_Sphinx_et_la_Grotte_de_la_Surprise_(NYPL_Hades-2359955-4044720).jpg', 'license' => null],
    'home' => ['file' => UP . 'halong-bay-floating-home-2008.jpg', 'w' => 1600, 'h' => 1200, 'resized' => true, 'author' => 'McKay Savage',
        'page' => 'https://commons.wikimedia.org/wiki/File:Vietnam_08_-_51_-_Halong_Bay_floating_village_(3170205623).jpg', 'license' => ['CC BY 2.0', 'https://creativecommons.org/licenses/by/2.0/']],
    'cuavan' => ['file' => CUA_VAN_PHOTO, 'w' => 1024, 'h' => 768, 'resized' => false, 'author' => 'David Stanley',
        'page' => 'https://commons.wikimedia.org/wiki/File:Cua_Van_Floating_Village.jpg', 'license' => ['CC BY 4.0', 'https://creativecommons.org/licenses/by/4.0/']],
    'fishing' => ['file' => UP . 'halong-bay-fishing-boat-2014.jpg', 'w' => 1600, 'h' => 1067, 'resized' => true, 'author' => 'Esin Üstün',
        'page' => 'https://commons.wikimedia.org/wiki/File:Fishermen_at_Ha_Long_Bay,_Vietnam_(15706153739).jpg', 'license' => ['CC BY 2.0', 'https://creativecommons.org/licenses/by/2.0/']],
    'hangtrai' => ['file' => UP . 'hang-trai-island-cua-van-2025.jpg', 'w' => 1024, 'h' => 768, 'resized' => false, 'author' => 'David Stanley',
        'page' => 'https://commons.wikimedia.org/wiki/File:Hang_Trai_Island.jpg', 'license' => ['CC BY 4.0', 'https://creativecommons.org/licenses/by/4.0/']],
];
// Inline figures: photo => [H2 section index (0-based), 'first' = after the section's first paragraph | 'last' = at its end].
$placement = ['postcard' => [0, 'first'], 'home' => [2, 'first'], 'cuavan' => [3, 'first'], 'fishing' => [4, 'last'], 'hangtrai' => [9, 'first']];

$lang = [
    'en' => [
        'slug' => 'ha-long-bay-floating-villages', 'category' => 'destinations', 'focus' => 'ha long bay floating villages',
        'links' => ['/destinations/cua-van-floating-village' => '/destinations/cua-van-floating-village', '/destinations' => '/destinations',
            '/itinerary/the-halong-immersion-3-days-2-nights-3-3.html' => '/itinerary/the-halong-immersion-3-days-2-nights-3-3.html'],
        'extra' => [['Green Ruby 1’s planned', 'Green Ruby 1', '/cruise/green-ruby-1-3.html'],
            ['includes Cua Van, Tien Ong Cave and a pearl farm', 'Tien Ong Cave', '/destinations/tien-ong-cave'],
            ['includes Cua Van, Tien Ong Cave and a pearl farm', 'a pearl farm', '/destinations/halong-bay-pearl-farm']],
        'sep' => ': ', 'photo' => 'Photo', 'via' => 'via Wikimedia Commons', 'resized' => 'resized', 'pd' => 'public domain', 'credits' => 'Photo credits',
        'credit' => 'Photo: Andrea Schaffer, CC BY 2.0, via Wikimedia Commons',
        'alt' => [
            'hero' => 'Floating houses moored below limestone cliffs in a Ha Long Bay fishing village, with a woman rowing a small boat in the foreground',
            'postcard' => 'Early twentieth-century postcard of a covered sampan on Ha Long Bay beneath limestone outcrops',
            'home' => 'A floating home with a wooden porch in a Ha Long Bay fishing village',
            'cuavan' => 'Floating structures and boats beneath the limestone islands at Cua Van, Ha Long Bay',
            'fishing' => 'A wooden fishing boat with masts and nets moored beside a limestone cliff in Ha Long Bay',
            'hangtrai' => 'Calm water between limestone islands around Hang Trai Island, with small boats in the distance',
        ],
        'cap' => [
            'hero' => 'Cover: a floating fishing village in Ha Long Bay, April 2011, three years before the relocation began. The photographer did not record which village.',
            'postcard' => 'A sampan in Ha Long Bay on a French postcard, “Le Sphinx et la Grotte de la Surprise”, published around 1900.',
            'home' => 'A floating home in a Ha Long Bay fishing village, December 2008. The village is not identified.',
            'cuavan' => 'Cua Van, January 2025.',
            'fishing' => 'A fishing boat in Ha Long Bay, November 2014.',
            'hangtrai' => 'Hang Trai Island, which shelters the Cua Van area, January 2025.',
        ],
    ],
    'vi' => [
        'slug' => 'lang-chai-noi-vinh-ha-long', 'category' => 'hanh-trinh', 'focus' => 'làng chài nổi hạ long',
        'links' => ['/destinations/cua-van-floating-village' => '/vi/dia-diem-tham-quan/lang-chai-cua-van', '/destinations' => '/vi/dia-diem-tham-quan',
            '/itinerary/the-halong-immersion-3-days-2-nights-3-3.html' => '/vi/hanh-trinh/3-ngay-2-dem-dau-an-ha-long-1-8.html'],
        'extra' => [['dự kiến của Green Ruby 1', 'Green Ruby 1', '/vi/du-thuyen/green-ruby-1-1.html'],
            ['có Cửa Vạn, Hang Tiên Ông và điểm tìm hiểu nghề nuôi ngọc trai', 'Hang Tiên Ông', '/vi/dia-diem-tham-quan/hang-tien-ong'],
            ['có Cửa Vạn, Hang Tiên Ông và điểm tìm hiểu nghề nuôi ngọc trai', 'nghề nuôi ngọc trai', '/vi/dia-diem-tham-quan/trai-ngoc-trai-ha-long']],
        'fix' => ['Anh có thể tìm hiểu thêm' => 'Bạn có thể tìm hiểu thêm', 'Anh có thể xem' => 'Bạn có thể xem'],
        'sep' => ': ', 'photo' => 'Ảnh', 'via' => 'qua Wikimedia Commons', 'resized' => 'đã thu nhỏ', 'pd' => 'phạm vi công cộng', 'credits' => 'Nguồn ảnh',
        'credit' => 'Ảnh: Andrea Schaffer, CC BY 2.0, qua Wikimedia Commons',
        'alt' => [
            'hero' => 'Những ngôi nhà bè neo dưới vách đá vôi tại một làng chài trên vịnh Hạ Long, phía trước là người phụ nữ chèo thuyền nhỏ',
            'postcard' => 'Bưu thiếp đầu thế kỷ XX chụp một chiếc thuyền mui trên vịnh Hạ Long, phía sau là các khối đá vôi',
            'home' => 'Một ngôi nhà nổi có hiên gỗ tại làng chài trên vịnh Hạ Long',
            'cuavan' => 'Nhà bè và thuyền dưới những đảo đá vôi tại khu vực Cửa Vạn, vịnh Hạ Long',
            'fishing' => 'Thuyền đánh cá bằng gỗ với cột buồm và lưới neo cạnh vách đá vôi trên vịnh Hạ Long',
            'hangtrai' => 'Mặt nước lặng giữa các đảo đá vôi quanh đảo Hang Trai, xa xa là những chiếc thuyền nhỏ',
        ],
        'cap' => [
            'hero' => 'Ảnh bìa: một làng chài nổi trên vịnh Hạ Long, tháng 4/2011, ba năm trước khi bắt đầu di dời. Người chụp không ghi tên làng.',
            'postcard' => 'Thuyền mui trên vịnh Hạ Long trong bưu thiếp tiếng Pháp “Le Sphinx et la Grotte de la Surprise”, phát hành khoảng năm 1900.',
            'home' => 'Một ngôi nhà nổi tại làng chài trên vịnh Hạ Long, tháng 12/2008. Không rõ tên làng.',
            'cuavan' => 'Cửa Vạn, tháng 1/2025.',
            'fishing' => 'Thuyền đánh cá trên vịnh Hạ Long, tháng 11/2014.',
            'hangtrai' => 'Đảo Hang Trai, nơi che chắn khu vực Cửa Vạn, tháng 1/2025.',
        ],
    ],
    'de' => [
        'slug' => 'schwimmende-doerfer-halong-bucht', 'category' => 'ziele-und-reiserouten', 'focus' => 'schwimmende Dörfer Halong-Bucht',
        'links' => ['/destinations/cua-van-floating-village' => '/de/destinations/cua-van-floating-village', '/destinations' => '/de/destinations',
            '/itinerary/the-halong-immersion-3-days-2-nights-3-3.html' => '/de/itinerary/the-halong-immersion-3-days-2-nights-13-27.html'],
        'extra' => [['auf Green Ruby 1 umfasst', 'Green Ruby 1', '/de/cruise/green-ruby-1-13.html'],
            ['umfasst Cua Van, die Tien-Ong-Höhle und eine Perlenfarm', 'Tien-Ong-Höhle', '/de/destinations/tien-ong-cave'],
            ['umfasst Cua Van, die Tien-Ong-Höhle und eine Perlenfarm', 'Perlenfarm', '/de/destinations/halong-bay-pearl-farm']],
        'sep' => ': ', 'photo' => 'Foto', 'via' => 'über Wikimedia Commons', 'resized' => 'verkleinert', 'pd' => 'gemeinfrei', 'credits' => 'Bildnachweis',
        'credit' => 'Foto: Andrea Schaffer, CC BY 2.0, über Wikimedia Commons',
        'alt' => [
            'hero' => 'Schwimmende Häuser unter Kalksteinfelsen in einem Fischerdorf der Ha-Long-Bucht, im Vordergrund rudert eine Frau ein kleines Boot',
            'postcard' => 'Postkarte vom Anfang des 20. Jahrhunderts: ein überdachter Sampan in der Ha-Long-Bucht vor Kalksteinfelsen',
            'home' => 'Ein schwimmendes Wohnhaus mit Holzveranda in einem Fischerdorf der Ha-Long-Bucht',
            'cuavan' => 'Schwimmende Anlagen und Boote unter den Kalksteininseln bei Cua Van in der Ha-Long-Bucht',
            'fishing' => 'Ein hölzernes Fischerboot mit Masten und Netzen vor einer Kalksteinwand in der Ha-Long-Bucht',
            'hangtrai' => 'Ruhiges Wasser zwischen Kalksteininseln rund um die Insel Hang Trai, in der Ferne kleine Boote',
        ],
        'cap' => [
            'hero' => 'Titelbild: ein schwimmendes Fischerdorf in der Ha-Long-Bucht, April 2011, drei Jahre vor Beginn der Umsiedlung. Der Fotograf hat das Dorf nicht benannt.',
            'postcard' => 'Ein Sampan in der Ha-Long-Bucht auf einer französischen Postkarte („Le Sphinx et la Grotte de la Surprise“), erschienen um 1900.',
            'home' => 'Ein schwimmendes Wohnhaus in einem Fischerdorf der Ha-Long-Bucht, Dezember 2008. Das Dorf ist nicht benannt.',
            'cuavan' => 'Cua Van, Januar 2025.',
            'fishing' => 'Ein Fischerboot in der Ha-Long-Bucht, November 2014.',
            'hangtrai' => 'Die Insel Hang Trai, die das Gebiet von Cua Van abschirmt, Januar 2025.',
        ],
    ],
    'fr' => [
        'slug' => 'villages-flottants-baie-d-halong', 'category' => 'destinations-et-itineraires', 'focus' => 'villages flottants baie d’Halong',
        'links' => ['/destinations/cua-van-floating-village' => '/fr/destinations/cua-van-floating-village', '/destinations' => '/fr/destinations',
            '/itinerary/the-halong-immersion-3-days-2-nights-3-3.html' => '/fr/itinerary/the-halong-immersion-3-days-2-nights-9-19.html'],
        'extra' => [['sur Green Ruby 1, comprend', 'Green Ruby 1', '/fr/cruise/green-ruby-1-9.html'],
            ['comprend Cua Van, la grotte Tien Ong et une ferme perlière', 'grotte Tien Ong', '/fr/destinations/tien-ong-cave'],
            ['comprend Cua Van, la grotte Tien Ong et une ferme perlière', 'ferme perlière', '/fr/destinations/halong-bay-pearl-farm']],
        'sep' => ' : ', 'photo' => 'Photo', 'via' => 'via Wikimedia Commons', 'resized' => 'redimensionnée', 'pd' => 'domaine public', 'credits' => 'Crédits photo',
        'credit' => 'Photo : Andrea Schaffer, CC BY 2.0, via Wikimedia Commons',
        'alt' => [
            'hero' => 'Maisons flottantes amarrées au pied de falaises calcaires dans un village de pêcheurs de la baie d’Ha Long, une femme rame au premier plan',
            'postcard' => 'Carte postale du début du XXe siècle : un sampan couvert dans la baie d’Ha Long, devant des rochers calcaires',
            'home' => 'Une maison flottante avec une véranda en bois dans un village de pêcheurs de la baie d’Ha Long',
            'cuavan' => 'Installations flottantes et bateaux au pied des îles calcaires à Cua Van, baie d’Ha Long',
            'fishing' => 'Un bateau de pêche en bois, avec mâts et filets, amarré contre une falaise calcaire dans la baie d’Ha Long',
            'hangtrai' => 'Eau calme entre les îles calcaires autour de l’île Hang Trai, avec de petits bateaux au loin',
        ],
        'cap' => [
            'hero' => 'Couverture : un village de pêcheurs flottant dans la baie d’Ha Long, avril 2011, trois ans avant le début du relogement. Le photographe n’a pas indiqué de quel village il s’agit.',
            'postcard' => 'Un sampan dans la baie d’Ha Long sur une carte postale française, « Le Sphinx et la Grotte de la Surprise », publiée vers 1900.',
            'home' => 'Une maison flottante dans un village de pêcheurs de la baie d’Ha Long, décembre 2008. Le village n’est pas identifié.',
            'cuavan' => 'Cua Van, janvier 2025.',
            'fishing' => 'Un bateau de pêche dans la baie d’Ha Long, novembre 2014.',
            'hangtrai' => 'L’île Hang Trai, qui abrite le secteur de Cua Van, janvier 2025.',
        ],
    ],
    'es' => [
        'slug' => 'pueblos-flotantes-bahia-de-halong', 'category' => 'destinos-e-itinerarios', 'focus' => 'pueblos flotantes bahía de Halong',
        'links' => ['/destinations/cua-van-floating-village' => '/es/destinations/cua-van-floating-village', '/destinations' => '/es/destinations',
            '/itinerary/the-halong-immersion-3-days-2-nights-3-3.html' => '/es/itinerary/the-halong-immersion-3-days-2-nights-11-23.html'],
        'extra' => [['de Green Ruby 1 incluye', 'Green Ruby 1', '/es/cruise/green-ruby-1-11.html'],
            ['incluye Cua Van, la cueva Tien Ong y una granja de perlas', 'cueva Tien Ong', '/es/destinations/tien-ong-cave'],
            ['incluye Cua Van, la cueva Tien Ong y una granja de perlas', 'granja de perlas', '/es/destinations/halong-bay-pearl-farm']],
        'sep' => ': ', 'photo' => 'Foto', 'via' => 'vía Wikimedia Commons', 'resized' => 'redimensionada', 'pd' => 'dominio público', 'credits' => 'Créditos fotográficos',
        'credit' => 'Foto: Andrea Schaffer, CC BY 2.0, vía Wikimedia Commons',
        'alt' => [
            'hero' => 'Casas flotantes amarradas bajo acantilados de piedra caliza en un pueblo pesquero de la bahía de Ha Long, con una mujer remando en primer plano',
            'postcard' => 'Postal de principios del siglo XX con un sampán cubierto en la bahía de Ha Long, ante formaciones de piedra caliza',
            'home' => 'Una casa flotante con porche de madera en un pueblo pesquero de la bahía de Ha Long',
            'cuavan' => 'Estructuras flotantes y barcas bajo las islas de piedra caliza en Cua Van, bahía de Ha Long',
            'fishing' => 'Un barco pesquero de madera con mástiles y redes amarrado junto a un acantilado calizo en la bahía de Ha Long',
            'hangtrai' => 'Aguas tranquilas entre islas de piedra caliza alrededor de la isla Hang Trai, con pequeñas barcas a lo lejos',
        ],
        'cap' => [
            'hero' => 'Portada: un pueblo pesquero flotante en la bahía de Ha Long, abril de 2011, tres años antes de que comenzara el traslado. El fotógrafo no indicó de qué pueblo se trata.',
            'postcard' => 'Un sampán en la bahía de Ha Long en una postal francesa, «Le Sphinx et la Grotte de la Surprise», publicada hacia 1900.',
            'home' => 'Una casa flotante en un pueblo pesquero de la bahía de Ha Long, diciembre de 2008. El pueblo no está identificado.',
            'cuavan' => 'Cua Van, enero de 2025.',
            'fishing' => 'Un barco pesquero en la bahía de Ha Long, noviembre de 2014.',
            'hangtrai' => 'La isla Hang Trai, que resguarda la zona de Cua Van, enero de 2025.',
        ],
    ],
    'ja' => [
        'slug' => 'ha-long-bay-floating-villages', 'category' => 'destinations-itineraries', 'focus' => 'ハロン湾 水上集落',
        'links' => ['/destinations/cua-van-floating-village' => '/ja/destinations/cua-van-floating-village', '/destinations' => '/ja/destinations',
            '/itinerary/the-halong-immersion-3-days-2-nights-3-3.html' => '/ja/itinerary/the-halong-immersion-3-days-2-nights-7-15.html'],
        'extra' => [['Green Ruby 1の予定する', 'Green Ruby 1', '/ja/cruise/green-ruby-1-7.html'],
            ['クアヴァン、ティエンオン洞窟、真珠養殖場が含まれます', 'ティエンオン洞窟', '/ja/destinations/tien-ong-cave'],
            ['クアヴァン、ティエンオン洞窟、真珠養殖場が含まれます', '真珠養殖場', '/ja/destinations/halong-bay-pearl-farm']],
        'sep' => '：', 'photo' => '写真', 'via' => 'Wikimedia Commons経由', 'resized' => '縮小', 'pd' => 'パブリックドメイン', 'credits' => '写真クレジット',
        'credit' => '写真：Andrea Schaffer、CC BY 2.0、Wikimedia Commons経由',
        'alt' => [
            'hero' => 'ハロン湾の漁村で石灰岩の崖の下に係留された浮き家と、手前で小舟を漕ぐ女性',
            'postcard' => '20世紀初頭の絵はがき。石灰岩の岩の前に浮かぶハロン湾の屋根付きサンパン',
            'home' => 'ハロン湾の漁村にある、木製のテラスが付いた浮き家',
            'cuavan' => 'ハロン湾クアヴァンの石灰岩の島々の下に並ぶ水上の建物と船',
            'fishing' => 'ハロン湾の石灰岩の崖のそばに係留された、帆柱と網を備えた木造漁船',
            'hangtrai' => 'ハンチャイ島周辺の石灰岩の島々に囲まれた静かな水面と、遠くの小舟',
        ],
        'cap' => [
            'hero' => '表紙：ハロン湾の水上漁村、2011年4月（陸上移住が始まる3年前）。撮影者は集落名を記録していません。',
            'postcard' => 'フランス語の絵はがき「Le Sphinx et la Grotte de la Surprise」に写るハロン湾のサンパン、1900年頃の発行。',
            'home' => 'ハロン湾の漁村の浮き家、2008年12月。集落名は不明です。',
            'cuavan' => 'クアヴァン、2025年1月。',
            'fishing' => 'ハロン湾の漁船、2014年11月。',
            'hangtrai' => 'クアヴァン一帯を囲むハンチャイ島、2025年1月。',
        ],
    ],
    'ko' => [
        'slug' => 'ha-long-bay-floating-villages', 'category' => 'destinations-itineraries', 'focus' => '하롱베이 수상 마을',
        'links' => ['/destinations/cua-van-floating-village' => '/ko/destinations/cua-van-floating-village', '/destinations' => '/ko/destinations',
            '/itinerary/the-halong-immersion-3-days-2-nights-3-3.html' => '/ko/itinerary/the-halong-immersion-3-days-2-nights-15-31.html'],
        'extra' => [['Green Ruby 1의 예정된', 'Green Ruby 1', '/ko/cruise/green-ruby-1-15.html'],
            ['꾸아반, 띠엔옹 동굴, 진주 양식장이 포함됩니다', '띠엔옹 동굴', '/ko/destinations/tien-ong-cave'],
            ['꾸아반, 띠엔옹 동굴, 진주 양식장이 포함됩니다', '진주 양식장', '/ko/destinations/halong-bay-pearl-farm']],
        'sep' => ': ', 'photo' => '사진', 'via' => 'Wikimedia Commons', 'resized' => '크기 조정', 'pd' => '퍼블릭 도메인', 'credits' => '사진 출처',
        'credit' => '사진: Andrea Schaffer, CC BY 2.0, Wikimedia Commons',
        'alt' => [
            'hero' => '하롱베이 어촌에서 석회암 절벽 아래 정박한 수상 가옥들과 앞쪽에서 작은 배를 젓는 여성',
            'postcard' => '석회암 바위 앞 하롱베이의 지붕 덮인 삼판선을 담은 20세기 초 엽서',
            'home' => '하롱베이 어촌의 나무 테라스가 딸린 수상 가옥',
            'cuavan' => '하롱베이 꾸아반의 석회암 섬 아래 떠 있는 수상 시설과 배',
            'fishing' => '하롱베이 석회암 절벽 옆에 정박한 돛대와 그물을 갖춘 목조 어선',
            'hangtrai' => '항짜이섬 주변 석회암 섬 사이의 잔잔한 바다와 멀리 보이는 작은 배들',
        ],
        'cap' => [
            'hero' => '표지: 하롱베이의 수상 어촌, 2011년 4월(이주가 시작되기 3년 전). 촬영자는 마을 이름을 기록하지 않았습니다.',
            'postcard' => '1900년경 발행된 프랑스어 엽서 「Le Sphinx et la Grotte de la Surprise」 속 하롱베이의 삼판선.',
            'home' => '하롱베이 어촌의 수상 가옥, 2008년 12월. 마을 이름은 알려져 있지 않습니다.',
            'cuavan' => '꾸아반, 2025년 1월.',
            'fishing' => '하롱베이의 어선, 2014년 11월.',
            'hangtrai' => '꾸아반 일대를 감싸는 항짜이섬, 2025년 1월.',
        ],
    ],
];

function fail(string $message): never
{
    fwrite(STDERR, "ERROR: $message\n");
    exit(1);
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** "Photo: Author, CC BY 2.0, via Wikimedia Commons (resized)" with links to the file page and the licence. */
function attribution(array $p, array $l): string
{
    $author = '<a href="' . e($p['page']) . '" target="_blank" rel="noreferrer noopener">' . e($p['author']) . '</a>';
    $licence = $p['license'] ? '<a href="' . e($p['license'][1]) . '" target="_blank" rel="noreferrer noopener">' . e($p['license'][0]) . '</a>' : e($l['pd']);

    return e($l['photo']) . $l['sep'] . $author . ', ' . $licence . ', ' . e($l['via']) . ($p['resized'] ? ' (' . e($l['resized']) . ')' : '');
}

function parse(string $text): array
{
    if (!preg_match('/^---\n(.*?)\n---\n(.*)$/s', $text, $m)) {
        fail('no front matter');
    }
    $meta = [];
    foreach (explode("\n", $m[1]) as $line) {
        if (preg_match('/^(\w+):\s*(.*)$/', $line, $kv)) {
            $meta[$kv[1]] = preg_replace('/^"(.*)"$/', '$1', trim($kv[2]));
        }
    }

    return [$meta, $m[2]];
}

$converter = new GithubFlavoredMarkdownConverter(['html_input' => 'strip', 'allow_unsafe_links' => false]);
$out = [];
foreach ($lang as $code => $l) {
    [$meta, $body] = parse((string) file_get_contents("$dir/ha-long-bay-floating-villages-$code.md"));
    ($meta['language'] ?? null) === $code || fail("$code: front matter language is " . ($meta['language'] ?? 'missing'));
    preg_match('/^\s*# (.+?)\n+\*(.+?)\*\n+(.*)$/s', $body, $m) || fail("$code: expected '# title' then an italic deck");
    [, $title, $lead, $md] = $m;
    $title = trim($title);
    $lead = trim($lead);

    foreach ($l['fix'] ?? [] as $from => $to) {
        substr_count($md, $from) === 1 || fail("$code fix: \"$from\" not found once");
        $md = str_replace($from, $to, $md);
    }
    // Internal links: every greenrubycruises.com URL must be mapped.
    $seen = [];
    $md = preg_replace_callback('/\]\((https:\/\/greenrubycruises\.com)([^)\s]*)\)/u', function ($x) use ($code, $l, &$seen) {
        $path = $x[2] ?: '/';
        isset($l['links'][$path]) || fail("$code: no mapping for $path");
        $seen[$path] = true;

        return '](' . $l['links'][$path] . ')';
    }, $md);
    count($seen) === count($l['links']) || fail("$code: not every mapped link was found");
    $byContext = [];
    foreach ($l['extra'] as [$context, $text, $path]) {
        $byContext[$context][] = [$text, $path];
    }
    foreach ($byContext as $context => $links) {
        substr_count($md, $context) === 1 || fail("$code: context \"$context\" not found once");
        $linked = $context;
        foreach ($links as [$text, $path]) {
            $before = $linked;
            $linked = preg_replace('/(?<!\[)' . preg_quote($text, '/') . '/u', "[$text]($path)", $linked, 1);
            $linked !== $before || fail("$code: \"$text\" not inside \"$context\"");
        }
        $md = str_replace($context, $linked, $md);
    }
    $html = trim($converter->convert($md)->getContent());
    // Blockquote editorial note: keep as a plain italic paragraph (the journal has no blockquote style for notes).
    $html = preg_replace('/<blockquote>\s*<p>(.*?)<\/p>\s*<\/blockquote>/s', '<p><em>$1</em></p>', $html);
    $html = preg_replace('/<a href="(https?:\/\/(?!greenrubycruises\.com)[^"]+)">/u', '<a href="$1" target="_blank" rel="noreferrer noopener">', $html);

    // Figures after fixed sections. Split at H2s: part 0 is before the first H2.
    $parts = preg_split('/(?=<h2>)/', $html);
    $sections = array_slice($parts, 1);
    count($sections) === 12 || fail("$code: expected 12 H2 sections, found " . count($sections));
    foreach ($placement as $key => [$index, $where]) {
        $p = $photos[$key];
        $figure = "\n<figure><img src=\"{$p['file']}\" alt=\"" . e($l['alt'][$key]) . "\" width=\"{$p['w']}\" height=\"{$p['h']}\" />"
            . '<figcaption>' . e($l['cap'][$key]) . ' ' . attribution($p, $l) . "</figcaption></figure>\n";
        if ($where === 'first') {
            $count = 0;
            $sections[$index] = preg_replace('/<\/p>/', "</p>$figure", $sections[$index], 1, $count);
            $count === 1 || fail("$code: no paragraph in section $index");
        } else {
            $sections[$index] = rtrim($sections[$index]) . $figure;
        }
    }
    // Cover credit with links, after the sources list (the cover itself only shows the plain-text credit).
    $sections[11] = rtrim($sections[11]) . "\n<p><small>" . e($l['credits']) . ' — ' . e($l['cap']['hero']) . ' ' . attribution($photos['hero'], $l) . "</small></p>\n";
    $html = $parts[0] . implode('', $sections);

    mb_strlen($meta['seo_title']) <= 65 || fail("$code: seo_title over 65");
    mb_strlen($meta['meta_description']) <= 160 || fail("$code: meta_description over 160");
    $out[$code] = [
        'slug' => $l['slug'], 'category' => $l['category'], 'title' => $title, 'lead' => $lead,
        'seo_title' => $meta['seo_title'], 'seo_description' => $meta['meta_description'], 'focus_keyword' => $l['focus'],
        'image_link' => $photos['hero']['file'], 'image_alt' => $l['alt']['hero'], 'image_credit' => $l['credit'],
        'content' => $html,
    ];
    file_put_contents("$dir/$code.html", "<!-- generated by scripts/build-floating-villages-20261201.php: review copy -->\n<h1>" . e($title) . "</h1>\n<p><em>" . e($lead) . "</em></p>\n$html\n");
    printf("%-3s %-40s seo_title %2d  desc %3d  figures %d  internal links %d\n", $code, $l['slug'], mb_strlen($meta['seo_title']),
        mb_strlen($meta['meta_description']), substr_count($html, '<figure>'), preg_match_all('/href="\//', $html));
}
file_put_contents("$dir/floating-villages-20261201.json", json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
echo "Wrote floating-villages-20261201.json\n";
