#!/usr/bin/env python3
"""
Ha Long Bay geology (2026-12-01): draws the four original explanatory diagrams of the article in seven languages as
SVG files (database/data/halong-geology-20261201/upload/2026/12/01/halong-geology-<diagram>-<lang>.svg).

    python3 scripts/geology-diagrams-20261201.py

Only facts stated in the approved article are drawn (no extra dates, depths or sea-level values); every diagram says it
is schematic and not to scale. Colours are the site's design tokens; fonts are system stacks because an SVG shown in
<img> cannot load the site's web fonts.
"""
import os
from xml.sax.saxutils import escape

OUT = os.path.join(os.path.dirname(__file__), '..', 'database', 'data', 'halong-geology-20261201', 'upload', '2026', '12', '01')

GREEN, GREEN_2, GOLD, GOLD_D, INK, MUTED, LINE, CREAM, PAPER = '#123a35', '#2c4b45', '#bb9e70', '#766344', '#273a35', '#5f6a63', '#cbcbbf', '#f7f4ed', '#fffefa'
ROCK, ROCK_D, ROCK_L, WATER, WATER_D, VEG = '#d8d1c1', '#b9ae97', '#e9e4d8', '#c9dcd7', '#8fb3ab', '#7f9b78'
SERIF = "Georgia, 'Times New Roman', 'Hiragino Mincho ProN', 'Yu Mincho', 'Noto Serif CJK JP', 'AppleMyungjo', 'Noto Serif KR', serif"
SANS = "'Helvetica Neue', Helvetica, Arial, 'Hiragino Sans', 'Yu Gothic', 'Noto Sans CJK JP', 'Apple SD Gothic Neo', 'Malgun Gothic', 'Noto Sans KR', sans-serif"

# ---------------------------------------------------------------------------------------------------------------
# Labels. "\n" = line break chosen by hand so the longest language still fits.
L = {
 'en': dict(
  t_title='Three geological clocks', t_sub='Approximate regional intervals · not to scale · not the age of any single island',
  t1d='about 500\nmillion years ago', t1='Oldest regional\ngeological record', t1s='seas, sediments,\nmoving continents',
  t2d='about 340–250\nmillion years ago', t2='Carboniferous–Permian\ncarbonate sediments\nbecome limestone', t2s='rock forms\nunder an ancient sea',
  t3d='Neogene–\nQuaternary', t3='Tower and cone karst\ndevelops on land', t3s='rain and groundwater\ndissolve the limestone',
  t4d='later', t4='The sea floods\nvalleys and depressions', t4s='higher peaks\nremain as islands',
  f_title='Fengcong and fenglin', f_l='Fengcong · clustered peaks', f_ld='Cones joined at the base,\nseparated by enclosed depressions',
  f_r='Fenglin · isolated towers', f_rd='Steep towers standing above\nlower, flatter ground', f_sea="today's sea level", f_dep='flooded depression', f_plain='flooded plain',
  f_note='Simplified cross-sections, not to scale. Both forms occur in Ha Long–Cat Ba.',
  s_title='How the sea entered a landscape formed on land', s1='1 · Karst forms on land', s2='2 · The sea advances', s2b='(transgression)', s3='3 · Today',
  s_low='lower sea level', s_rain='rain', s_valley='valley', s_dep='depression', s_rise='rising sea', s_island='island', s_channel='channel', s_lake='marine lake', s_notch='notch',
  s_note='Schematic. Sea level rose and fell more than once; movements of the land also played a part.',
  c_title='How a limestone cave forms', c1='Rain takes up CO₂ and\nbecomes weakly acidic', c2='Water follows fractures\nand dissolves the rock', c3='Passages open where\nwater once filled the rock',
  c4='The water level falls: the\ncave is left high and dry', c5='Waves and dissolution cut\na notch at the waterline', c_former='former water level', c_today="today's sea level",
  c_stalactite='stalactite', c_stalagmite='stalagmite', c_column='column', c_note='Simplified cross-section, not to scale. Each cave must be studied on its own.'),
 'vi': dict(
  t_title='Ba mốc thời gian địa chất', t_sub='Khoảng thời gian gần đúng của cả vùng · không theo tỷ lệ · không phải tuổi của từng đảo',
  t1d='khoảng 500\ntriệu năm trước', t1='Dấu vết địa chất\ncổ nhất của khu vực', t1s='biển cổ, trầm tích,\nvận động kiến tạo',
  t2d='khoảng 340–250\ntriệu năm trước', t2='Trầm tích carbonat\nCarbon–Permi\nhóa thành đá vôi', t2s='đá hình thành\ndưới biển cổ',
  t3d='Neogen–\nĐệ Tứ', t3='Địa hình karst tháp\nvà chóp phát triển\ntrên đất liền', t3s='nước mưa, nước ngầm\nhòa tan đá vôi',
  t4d='sau đó', t4='Biển làm ngập\nthung lũng, vùng trũng', t4s='các đỉnh cao còn lại\nthành đảo',
  f_title='Fengcong và fenglin', f_l='Fengcong · cụm núi', f_ld='Các chóp đá liền chân,\nngăn cách bởi những hố trũng kín',
  f_r='Fenglin · tháp đá đơn lẻ', f_rd='Tháp đá dốc đứng nhô lên\ntrên nền đất thấp, bằng phẳng', f_sea='mực nước biển hiện nay', f_dep='hố trũng ngập nước', f_plain='đồng bằng ngập nước',
  f_note='Mặt cắt đơn giản hóa, không theo tỷ lệ. Cả hai dạng đều có ở Hạ Long – Cát Bà.',
  s_title='Biển tràn vào một địa hình đã hình thành trên đất liền', s1='1 · Karst hình thành trên cạn', s2='2 · Biển tiến', s2b='(biển dâng)', s3='3 · Ngày nay',
  s_low='mực nước biển thấp hơn', s_rain='mưa', s_valley='thung lũng', s_dep='hố trũng', s_rise='nước biển dâng', s_island='đảo', s_channel='lạch nước', s_lake='hồ nước mặn', s_notch='ngấn biển',
  s_note='Sơ đồ minh họa. Mực nước biển đã nhiều lần lên xuống; chuyển động của vỏ Trái Đất cũng góp phần.',
  c_title='Hang động đá vôi hình thành thế nào', c1='Nước mưa hấp thụ CO₂,\ntrở nên có tính axit nhẹ', c2='Nước thấm theo khe nứt\nvà hòa tan đá', c3='Hang mở ra ở nơi nước\ntừng lấp đầy khối đá',
  c4='Mực nước hạ xuống: hang\nnằm cao và khô ráo', c5='Sóng và hòa tan khoét\nngấn ở mép nước', c_former='mực nước trước đây', c_today='mực nước biển hiện nay',
  c_stalactite='nhũ đá', c_stalagmite='măng đá', c_column='cột đá', c_note='Mặt cắt đơn giản hóa, không theo tỷ lệ. Mỗi hang cần được nghiên cứu riêng.'),
 'de': dict(
  t_title='Drei geologische Zeitskalen', t_sub='Ungefähre regionale Zeiträume · nicht maßstäblich · nicht das Alter einzelner Inseln',
  t1d='vor etwa 500\nMillionen Jahren', t1='Ältestes regionales\ngeologisches Archiv', t1s='Meere, Sedimente,\nKrustenbewegungen',
  t2d='vor etwa 340–250\nMillionen Jahren', t2='Karbonatsedimente\naus Karbon und Perm\nwerden zu Kalkstein', t2s='Gestein entsteht\nim Urmeer',
  t3d='Neogen–\nQuartär', t3='Turm- und Kegelkarst\nentsteht an Land', t3s='Regen und Grundwasser\nlösen den Kalk',
  t4d='später', t4='Das Meer überflutet\nTäler und Senken', t4s='höhere Gipfel\nbleiben als Inseln',
  f_title='Fengcong und fenglin', f_l='Fengcong · Kegelgruppen', f_ld='Am Fuß verbundene Kegel,\ngetrennt durch geschlossene Senken',
  f_r='Fenglin · einzelne Türme', f_rd='Steile Türme über tieferem,\nflacherem Gelände', f_sea='heutiger Meeresspiegel', f_dep='überflutete Senke', f_plain='überflutete Ebene',
  f_note='Vereinfachte Querschnitte, nicht maßstäblich. Beide Formen kommen in Ha Long–Cat Ba vor.',
  s_title='Wie das Meer eine an Land entstandene Landschaft eroberte', s1='1 · Karst entsteht an Land', s2='2 · Das Meer dringt vor', s2b='(Transgression)', s3='3 · Heute',
  s_low='tieferer Meeresspiegel', s_rain='Regen', s_valley='Tal', s_dep='Senke', s_rise='steigendes Meer', s_island='Insel', s_channel='Kanal', s_lake='Meeressee', s_notch='Kerbe',
  s_note='Schematisch. Der Meeresspiegel stieg und fiel mehrmals; auch Landbewegungen spielten mit.',
  c_title='Wie eine Kalksteinhöhle entsteht', c1='Regen nimmt CO₂ auf\nund wird schwach sauer', c2='Wasser folgt Klüften\nund löst das Gestein', c3='Gänge öffnen sich, wo einst\nWasser das Gestein füllte',
  c4='Der Wasserspiegel sinkt: die\nHöhle liegt hoch und trocken', c5='Wellen und Lösung formen\neine Kerbe an der Wasserlinie', c_former='früherer Wasserspiegel', c_today='heutiger Meeresspiegel',
  c_stalactite='Stalaktit', c_stalagmite='Stalagmit', c_column='Säule', c_note='Vereinfachter Querschnitt, nicht maßstäblich. Jede Höhle muss einzeln untersucht werden.'),
 'fr': dict(
  t_title='Trois horloges géologiques', t_sub='Intervalles régionaux approximatifs · pas à l’échelle · pas l’âge d’une île en particulier',
  t1d='il y a environ\n500 millions d’années', t1='Plus ancien témoin\ngéologique régional', t1s='mers, sédiments,\nmouvements tectoniques',
  t2d='il y a environ\n340–250 Ma', t2='Les sédiments carbonatés\ndu Carbonifère–Permien\ndeviennent calcaire', t2s='la roche naît\nsous une mer ancienne',
  t3d='Néogène–\nQuaternaire', t3='Le karst à tours et\nà cônes se forme à terre', t3s='pluie et eaux souterraines\ndissolvent le calcaire',
  t4d='plus tard', t4='La mer envahit\nvallées et dépressions', t4s='les sommets les plus\nhauts deviennent des îles',
  f_title='Fengcong et fenglin', f_l='Fengcong · pitons groupés', f_ld='Cônes soudés à la base,\nséparés par des dépressions fermées',
  f_r='Fenglin · tours isolées', f_rd='Tours abruptes dominant\nun terrain plus bas et plat', f_sea='niveau marin actuel', f_dep='dépression inondée', f_plain='plaine inondée',
  f_note='Coupes simplifiées, pas à l’échelle. Les deux formes existent à Ha Long–Cat Ba.',
  s_title='Comment la mer a envahi un relief formé à terre', s1='1 · Le karst se forme à terre', s2='2 · La mer avance', s2b='(transgression)', s3='3 · Aujourd’hui',
  s_low='niveau marin plus bas', s_rain='pluie', s_valley='vallée', s_dep='dépression', s_rise='mer qui monte', s_island='île', s_channel='chenal', s_lake='lac marin', s_notch='encoche',
  s_note='Schéma. Le niveau marin a monté et baissé à plusieurs reprises ; les mouvements du sol ont aussi joué.',
  c_title='Comment se forme une grotte calcaire', c1='La pluie capte du CO₂ et\ndevient légèrement acide', c2='L’eau suit les fractures\net dissout la roche', c3='Des galeries s’ouvrent là où\nl’eau remplissait la roche',
  c4='Le niveau de l’eau baisse : la\ngrotte reste en hauteur, à sec', c5='Vagues et dissolution creusent\nune encoche au niveau de l’eau', c_former='ancien niveau de l’eau', c_today='niveau marin actuel',
  c_stalactite='stalactite', c_stalagmite='stalagmite', c_column='colonne', c_note='Coupe simplifiée, pas à l’échelle. Chaque grotte doit être étudiée individuellement.'),
 'es': dict(
  t_title='Tres relojes geológicos', t_sub='Intervalos regionales aproximados · sin escala · no es la edad de ninguna isla concreta',
  t1d='hace unos 500\nmillones de años', t1='Registro geológico\nregional más antiguo', t1s='mares, sedimentos,\nmovimientos tectónicos',
  t2d='hace unos 340–250\nmillones de años', t2='Sedimentos carbonatados\ndel Carbonífero–Pérmico\nse convierten en caliza', t2s='la roca se forma\nbajo un mar antiguo',
  t3d='Neógeno–\nCuaternario', t3='El karst de torres y\nconos se desarrolla en tierra', t3s='la lluvia y el agua subterránea\ndisuelven la caliza',
  t4d='después', t4='El mar inunda\nvalles y depresiones', t4s='las cumbres más altas\nquedan como islas',
  f_title='Fengcong y fenglin', f_l='Fengcong · picos agrupados', f_ld='Conos unidos en la base,\nseparados por depresiones cerradas',
  f_r='Fenglin · torres aisladas', f_rd='Torres escarpadas sobre\nterreno más bajo y llano', f_sea='nivel del mar actual', f_dep='depresión inundada', f_plain='llanura inundada',
  f_note='Cortes simplificados, sin escala. Ambas formas existen en Ha Long–Cat Ba.',
  s_title='Cómo el mar invadió un paisaje formado en tierra', s1='1 · El karst se forma en tierra', s2='2 · El mar avanza', s2b='(transgresión)', s3='3 · Hoy',
  s_low='nivel del mar más bajo', s_rain='lluvia', s_valley='valle', s_dep='depresión', s_rise='mar que sube', s_island='isla', s_channel='canal', s_lake='lago marino', s_notch='muesca',
  s_note='Esquema. El nivel del mar subió y bajó varias veces; los movimientos del terreno también influyeron.',
  c_title='Cómo se forma una cueva de caliza', c1='La lluvia absorbe CO₂ y se\nvuelve ligeramente ácida', c2='El agua sigue las fracturas\ny disuelve la roca', c3='Se abren galerías donde el\nagua llenaba la roca',
  c4='El nivel del agua baja: la\ncueva queda alta y seca', c5='Olas y disolución excavan\nuna muesca junto al agua', c_former='antiguo nivel del agua', c_today='nivel del mar actual',
  c_stalactite='estalactita', c_stalagmite='estalagmita', c_column='columna', c_note='Corte simplificado, sin escala. Cada cueva debe estudiarse por separado.'),
 'ja': dict(
  t_title='三つの地質時間', t_sub='地域全体のおおよその年代 · 縮尺は不正確 · 個々の島の年齢ではありません',
  t1d='約5億年前', t1='地域で最も古い\n地質の記録', t1s='海・堆積物・\n地殻変動',
  t2d='約3億4000万〜\n2億5000万年前', t2='石炭紀〜ペルム紀の\n炭酸塩堆積物が\n石灰岩になる', t2s='古い海の底で\n岩ができる',
  t3d='新第三紀〜\n第四紀', t3='陸上でタワー状・\n円錐状のカルストが発達', t3s='雨と地下水が\n石灰岩を溶かす',
  t4d='その後', t4='海が谷や\nくぼ地に入り込む', t4s='高い峰が\n島として残る',
  f_title='fengcong と fenglin', f_l='fengcong · 峰の集まり', f_ld='根元でつながった円錐峰。\n閉じたくぼ地で隔てられる',
  f_r='fenglin · 孤立した岩塔', f_rd='低く平らな土地から\nそびえる急峻な岩塔', f_sea='現在の海面', f_dep='水没したくぼ地', f_plain='水没した平地',
  f_note='簡略化した断面図（縮尺は不正確）。どちらもハロン湾・カットバ諸島に見られます。',
  s_title='陸でできた地形に海が入り込むまで', s1='1 · 陸上でカルストが発達', s2='2 · 海が進入する', s2b='（海進）', s3='3 · 現在',
  s_low='現在より低い海面', s_rain='雨', s_valley='谷', s_dep='くぼ地', s_rise='上昇する海面', s_island='島', s_channel='水路', s_lake='海水の湖', s_notch='ノッチ',
  s_note='模式図。海面は何度も上下し、陸地の動きも影響しました。',
  c_title='石灰岩の洞窟ができるまで', c1='雨がCO₂を取り込み\n弱い酸性になる', c2='水が割れ目に沿って\n岩を溶かす', c3='水で満たされていた所に\n通路が開く',
  c4='水位が下がり、洞窟が\n高い位置に乾いて残る', c5='波と溶食で水際に\nノッチが刻まれる', c_former='かつての水位', c_today='現在の海面',
  c_stalactite='鍾乳石', c_stalagmite='石筍', c_column='石柱', c_note='簡略化した断面図（縮尺は不正確）。洞窟ごとに個別の調査が必要です。'),
 'ko': dict(
  t_title='세 가지 지질 시계', t_sub='지역 전체의 대략적인 시기 · 축척 없음 · 개별 섬의 나이가 아님',
  t1d='약 5억 년 전', t1='지역에서 가장 오래된\n지질 기록', t1s='바다, 퇴적물,\n지각 운동',
  t2d='약 3억 4천만~\n2억 5천만 년 전', t2='석탄기–페름기\n탄산염 퇴적물이\n석회암이 됨', t2s='고대 바다 아래에서\n암석 형성',
  t3d='신제3기–\n제4기', t3='육지에서 탑 모양·\n원뿔 모양 카르스트 발달', t3s='빗물과 지하수가\n석회암을 녹임',
  t4d='그 후', t4='바다가 골짜기와\n움푹한 땅을 덮음', t4s='높은 봉우리가\n섬으로 남음',
  f_title='펑충(fengcong)과 펑린(fenglin)', f_l='펑충 · 모여 있는 봉우리', f_ld='밑부분이 이어진 원뿔 봉우리,\n닫힌 웅덩이로 나뉨',
  f_r='펑린 · 홀로 선 탑', f_rd='낮고 평평한 땅 위로\n솟은 가파른 탑', f_sea='현재 해수면', f_dep='물에 잠긴 웅덩이', f_plain='물에 잠긴 평지',
  f_note='단순화한 단면도, 축척 없음. 두 형태 모두 하롱베이–깟바 군도에 있습니다.',
  s_title='육지에서 만들어진 지형에 바다가 들어오기까지', s1='1 · 육지에서 카르스트 형성', s2='2 · 바다가 들어옴', s2b='(해진)', s3='3 · 현재',
  s_low='지금보다 낮은 해수면', s_rain='비', s_valley='골짜기', s_dep='웅덩이', s_rise='상승하는 바다', s_island='섬', s_channel='수로', s_lake='바닷물 호수', s_notch='노치',
  s_note='모식도. 해수면은 여러 차례 오르내렸고, 땅의 움직임도 영향을 주었습니다.',
  c_title='석회암 동굴이 만들어지는 과정', c1='빗물이 CO₂를 흡수해\n약한 산성이 됨', c2='물이 틈을 따라\n암석을 녹임', c3='물이 차 있던 곳에\n통로가 열림',
  c4='수위가 낮아져 동굴이\n높고 마른 곳에 남음', c5='파도와 용식이 물가에\n노치를 새김', c_former='과거의 수위', c_today='현재 해수면',
  c_stalactite='종유석', c_stalagmite='석순', c_column='석주', c_note='단순화한 단면도, 축척 없음. 동굴마다 따로 연구해야 합니다.'),
}


W = 600  # drawn at the article's display width: 1:1 on desktop, ~0.6 on phones (labels stay >= ~11 px)
CJK = ('ja', 'ko')


def wrap(s, lang, width=46):
    """Hand-made breaks are kept; longer lines are wrapped (by words, or by characters for Japanese)."""
    out = []
    for line in s.split('\n'):
        limit = width // 2 if lang in CJK else width
        if len(line) <= limit:
            out.append(line)
            continue
        if lang == 'ja':
            while len(line) > limit:
                out.append(line[:limit]); line = line[limit:]
            out.append(line)
            continue
        cur = ''
        for word in line.split(' '):
            if cur and len(cur) + 1 + len(word) > limit:
                out.append(cur); cur = word
            else:
                cur = f'{cur} {word}'.strip()
        out.append(cur)
    return '\n'.join(out)


def text(x, y, s, size=20, fill=INK, family=SANS, anchor='middle', weight='normal', lh=1.3, style='normal'):
    lines = s.split('\n')
    spans = ''.join(f'<tspan x="{x}" dy="{0 if i == 0 else size * lh:.1f}">{escape(line)}</tspan>' for i, line in enumerate(lines))
    fam = escape(family, {'"': '&quot;'})
    return (f'<text x="{x}" y="{y}" font-family="{fam}" font-size="{size}" fill="{fill}" text-anchor="{anchor}" '
            f'font-weight="{weight}" font-style="{style}">{spans}</text>')


def nlines(s):
    return s.count('\n') + 1


def svg(h, title, desc, body, lang):
    h = int(-(-h // 1))
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {h}" width="{W}" height="{h}" role="img" lang="{lang}" aria-labelledby="t d">'
            f'<title id="t">{escape(title)}</title><desc id="d">{escape(desc)}</desc>'
            f'<rect width="{W}" height="{h}" fill="{PAPER}"/>{body}</svg>\n')


def header(l, title_key, sub=None):
    lang = l['lang']
    t = wrap(l[title_key], lang, 30)
    b = [text(W / 2, 50, t, 30, GREEN, SERIF, lh=1.2)]
    y = 50 + (nlines(t) - 1) * 36
    if sub:
        st = wrap(sub, lang, 52)
        b.append(text(W / 2, y + 36, st, 16, MUTED, lh=1.35))
        y += 36 + (nlines(st) - 1) * 21.6
    return b, y + 30


def footer(b, y, note, lang):
    nt = wrap(note, lang, 54)
    b.append(f'<line x1="40" y1="{y}" x2="{W - 40}" y2="{y}" stroke="{LINE}"/>')
    b.append(text(W / 2, y + 30, nt, 16, MUTED, style='italic', lh=1.35))
    return y + 30 + (nlines(nt) - 1) * 21.6 + 24


def timeline(l):
    lang = l['lang']
    b, y = header(l, 't_title', l['t_sub'].replace(' · ', ' · '))
    y += 20
    x = 70
    top = y
    stops = []
    for i in range(4):
        k = f't{i + 1}'
        d = l[k + 'd'].replace('–\n', '–').replace('\n', ' ') if lang not in CJK else l[k + 'd'].replace('\n', '')
        main, small = l[k], l[k + 's']
        h = 34 + nlines(main) * 26 + nlines(small) * 22 + 34
        stops.append((y, d, main, small)); y += h
    b.append(f'<line x1="{x}" y1="{top - 6}" x2="{x}" y2="{y - 40}" stroke="{GOLD}" stroke-width="2"/>')
    b.append(f'<path d="M{x - 7},{y - 42} L{x},{y - 26} L{x + 7},{y - 42} Z" fill="{GOLD}"/>')
    for sy, d, main, small in stops:
        b.append(f'<circle cx="{x}" cy="{sy}" r="11" fill="{PAPER}" stroke="{GREEN}" stroke-width="3"/><circle cx="{x}" cy="{sy}" r="4.5" fill="{GREEN}"/>')
        b.append(text(x + 32, sy + 8, d, 23, GREEN, SERIF, anchor='start'))
        b.append(text(x + 32, sy + 42, main, 19, INK, anchor='start', weight='bold', lh=1.35))
        b.append(text(x + 32, sy + 42 + nlines(main) * 25.6 + 2, small, 16, MUTED, anchor='start', style='italic', lh=1.35))
    return svg(y + 10, l['t_title'], l['t_sub'], ''.join(b), lang)


def ridge(points, fill, stroke):
    d = 'M' + ' L'.join(f'{x:.0f},{y:.0f}' for x, y in points) + ' Z'
    return f'<path d="{d}" fill="{fill}" stroke="{stroke}" stroke-width="1.5" stroke-linejoin="round"/>'


def fengcong_fenglin(l):
    lang = l['lang']
    b, y = header(l, 'f_title')
    for side in ('l', 'r'):
        t = l['f_' + side]
        b.append(text(W / 2, y + 8, t, 22, GREEN, SERIF))
        top = y + 30
        base, sea = top + 250, top + 205
        b.append(f'<rect x="40" y="{sea}" width="{W - 80}" height="{base - sea}" fill="{WATER}"/>')
        if side == 'l':
            xs = [40, 40, 70, 120, 170, 200, 230, 280, 330, 360, 390, 440, 490, 515, 560, 560]
            ys = [base, top + 150, top + 120, top + 20, top + 120, top + 220, top + 120, top + 0, top + 120, top + 225, top + 120, top + 15, top + 120, top + 218, top + 150, base]
            b.append(ridge(list(zip(xs, ys)), ROCK, ROCK_D))
            for dx in (200, 360, 515):
                b.append(f'<path d="M{dx - 18},{sea} L{dx + 18},{sea} L{dx},{sea + 20} Z" fill="{WATER}"/>')
            label, lx = l['f_dep'], 360
        else:
            b.append(ridge([(40, base), (40, sea + 18), (W - 40, sea + 18), (W - 40, base)], ROCK_L, ROCK_D))
            for cx, tp, w in ((140, top + 20, 64), (300, top - 5, 58), (450, top + 45, 72)):
                b.append(ridge([(cx - w / 2, sea + 18), (cx - w / 2 + 6, top + 110), (cx - w / 2 + 13, tp + 28), (cx, tp), (cx + w / 2 - 11, tp + 24), (cx + w / 2 - 4, top + 120), (cx + w / 2, sea + 18)], ROCK, ROCK_D))
            b.append(f'<rect x="40" y="{sea}" width="{W - 80}" height="18" fill="{WATER}" opacity="0.85"/>')
            label, lx = l['f_plain'], 375
        b.append(f'<line x1="40" y1="{sea}" x2="{W - 40}" y2="{sea}" stroke="{WATER_D}" stroke-width="2" stroke-dasharray="7 6"/>')
        b.append(text(lx, base + 26, label, 16, GREEN_2, style='italic'))
        b.append(f'<line x1="{lx}" y1="{base + 8}" x2="{lx}" y2="{sea + 6}" stroke="{GREEN_2}" stroke-width="1"/>')
        b.append(text(W - 48, sea + 17 if side == 'l' else sea - 8, l['f_sea'], 15, GREEN_2 if side == 'l' else WATER_D, anchor='end'))
        desc = l['f_' + side + 'd']
        b.append(text(W / 2, base + 62, desc, 18, INK, lh=1.35))
        y = base + 62 + (nlines(desc) - 1) * 24.3 + 54
    y = footer(b, y, l['f_note'], lang)
    return svg(y, l['f_title'], l['f_note'], ''.join(b), lang)


def sea_level(l):
    lang = l['lang']
    b, y = header(l, 's_title')
    b.insert(0, f'<defs><marker id="arrow" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto"><path d="M0,0 L10,5 L0,10 Z" fill="{GREEN_2}"/></marker></defs>')
    prof = [(0, 230), (0, 150), (40, 110), (75, 10), (110, 110), (150, 195), (190, 195), (225, 105), (265, 0), (300, 110), (330, 170), (360, 168), (390, 105), (430, 40),
            (470, 110), (500, 200), (520, 130), (520, 230)]
    for i, lvl in enumerate((208, 150, 125)):
        t = l[f's{i + 1}'] + ('\n' + l['s2b'] if i == 1 else '')
        b.append(text(W / 2, y + 6, t, 22, GREEN, SERIF, lh=1.25))
        top = y + 30 + (nlines(t) - 1) * 27
        ox = 40
        b.append(f'<rect x="{ox}" y="{top}" width="520" height="240" fill="{CREAM}" stroke="{LINE}"/>')
        b.append(ridge([(ox + px, top + 10 + py) for px, py in prof], ROCK, ROCK_D))
        sea = top + lvl + 10
        b.append(f'<rect x="{ox}" y="{sea}" width="520" height="{top + 240 - sea}" fill="{WATER}" opacity="0.8"/>')
        b.append(f'<line x1="{ox}" y1="{sea}" x2="{ox + 520}" y2="{sea}" stroke="{WATER_D}" stroke-width="2" stroke-dasharray="7 6"/>')
        if i == 0:
            for rx in (60, 170, 330, 450):
                b.append(f'<line x1="{ox + rx}" y1="{top + 14}" x2="{ox + rx - 8}" y2="{top + 32}" stroke="{WATER_D}" stroke-width="2" stroke-linecap="round"/>')
            b.append(text(ox + 485, top + 32, l['s_rain'], 16, WATER_D, anchor='end'))
            b.append(text(ox + 170, top + 196, l['s_valley'], 16, GREEN_2, style='italic'))
            b.append(text(ox + 345, top + 168, l['s_dep'], 16, GREEN_2, style='italic'))
            b.append(text(ox + 512, sea + 22, l['s_low'], 15, GREEN_2, anchor='end'))
        elif i == 1:
            b.append(f'<path d="M{ox + 495},{sea + 60} L{ox + 495},{sea + 12}" stroke="{GREEN_2}" stroke-width="2.5" marker-end="url(#arrow)"/>')
            b.append(text(ox + 480, sea + 50, l['s_rise'], 16, GREEN_2, anchor='end'))
        else:
            b.append(text(ox + 170, sea + 34, l['s_channel'], 16, GREEN_2, style='italic'))
            b.append(text(ox + 345, sea + 34, l['s_lake'], 16, GREEN_2, style='italic'))
            b.append(text(ox + 205, top + 40, l['s_island'], 16, GREEN_2, anchor='end'))
            b.append(f'<line x1="{ox + 210}" y1="{top + 35}" x2="{ox + 250}" y2="{top + 35}" stroke="{GREEN_2}" stroke-width="1"/>')
            nx = ox + 512
            b.append(f'<path d="M{nx},{sea - 12} q-12,12 0,24" fill="{WATER}" stroke="{GOLD_D}" stroke-width="2"/>')
            b.append(text(nx - 16, sea - 18, l['s_notch'], 16, GOLD_D, anchor='end'))
        y = top + 240 + 52
    y = footer(b, y - 10, l['s_note'], lang)
    return svg(y, l['s_title'], l['s_note'], ''.join(b), lang)


def cave(l):
    lang = l['lang']
    b, y = header(l, 'c_title')
    o = y + 10  # top of the drawing
    sea, former = o + 470, o + 175
    b.append(f'<rect x="20" y="{sea}" width="{W - 40}" height="70" fill="{WATER}"/>')
    b.append(ridge([(60, o + 540), (60, o + 470), (75, o + 330), (115, o + 170), (185, o + 70), (295, o + 40), (410, o + 60), (495, o + 140), (540, o + 260), (565, o + 390), (575, o + 470), (575, o + 540)], ROCK, ROCK_D))
    b.append(f'<path d="M60,{sea} L575,{sea} L575,{o + 540} L60,{o + 540} Z" fill="{WATER}" opacity="0.8"/>')
    for x1, y1, x2, y2 in ((215, 90, 250, 250), (330, 55, 312, 230), (430, 105, 405, 270)):
        b.append(f'<line x1="{x1}" y1="{o + y1}" x2="{x2}" y2="{o + y2}" stroke="{ROCK_D}" stroke-width="2" stroke-dasharray="5 5"/>')
    for x in (150, 220, 290, 360, 430):
        b.append(f'<line x1="{x}" y1="{o - 4}" x2="{x - 8}" y2="{o + 14}" stroke="{WATER_D}" stroke-width="2" stroke-linecap="round"/>')
    b.append(text(470, o + 10, 'CO₂', 17, WATER_D, anchor='start', weight='bold'))
    cy = o + 250
    b.append(f'<path d="M190,{cy} Q260,{cy - 45} 350,{cy - 38} Q440,{cy - 30} 470,{cy + 12} Q420,{cy + 48} 330,{cy + 50} Q240,{cy + 50} 190,{cy} Z" fill="{PAPER}" stroke="{ROCK_D}" stroke-width="1.5"/>')
    for x, ln in ((255, 32), (285, 20), (390, 30), (420, 18)):
        b.append(f'<path d="M{x - 6},{cy - 36} L{x + 6},{cy - 36} L{x},{cy - 36 + ln} Z" fill="{ROCK_D}"/>')
    for x, ln in ((262, 26), (405, 22)):
        b.append(f'<path d="M{x - 7},{cy + 48} L{x + 7},{cy + 48} L{x},{cy + 48 - ln} Z" fill="{ROCK_D}"/>')
    b.append(f'<rect x="335" y="{cy - 39}" width="10" height="88" fill="{ROCK_D}"/>')
    b.append(f'<line x1="60" y1="{former}" x2="580" y2="{former}" stroke="{WATER_D}" stroke-width="1.5" stroke-dasharray="3 6"/>')
    b.append(text(580, former - 8, l['c_former'], 15, WATER_D, anchor='end', style='italic'))
    b.append(f'<line x1="20" y1="{sea}" x2="{W - 20}" y2="{sea}" stroke="{WATER_D}" stroke-width="2" stroke-dasharray="7 6"/>')
    b.append(text(W - 20, sea + 24, l['c_today'], 15, WATER_D, anchor='end', style='italic'))
    b.append(f'<path d="M570,{sea - 26} q-22,26 0,40" fill="{WATER}" stroke="{GOLD_D}" stroke-width="2"/>')
    b.append(f'<line x1="180" y1="{cy - 52}" x2="250" y2="{cy - 22}" stroke="{GREEN_2}" stroke-width="1"/>' + text(176, cy - 54, l['c_stalactite'], 15, GREEN_2, anchor='end', style='italic'))
    b.append(f'<line x1="478" y1="{cy + 66}" x2="410" y2="{cy + 36}" stroke="{GREEN_2}" stroke-width="1"/>' + text(482, cy + 72, l['c_stalagmite'], 15, GREEN_2, anchor='start', style='italic'))
    b.append(text(340, cy + 76, l['c_column'], 15, GREEN_2, style='italic'))
    calls = [(440, o + 6), (238, o + 150), (205, cy + 22), (480, cy - 30), (545, sea - 8)]
    for n, (cx, cyy) in enumerate(calls, 1):
        b.append(f'<circle cx="{cx}" cy="{cyy}" r="14" fill="{GREEN}"/>' + text(cx, cyy + 5, str(n), 15, PAPER, weight='bold'))
    y = o + 580
    for n in range(1, 6):
        t = l[f'c{n}'].replace('\n', ' ') if lang not in CJK else l[f'c{n}'].replace('\n', '')
        t = wrap(t, lang, 44)
        b.append(f'<circle cx="54" cy="{y - 6}" r="14" fill="{GREEN}"/>' + text(54, y - 1, str(n), 15, PAPER, weight='bold'))
        b.append(text(84, y, t, 19, INK, anchor='start', lh=1.35))
        y += nlines(t) * 25.7 + 16
    b.append(text(W / 2, y + 16, 'CaCO₃ + CO₂ + H₂O ⇌ Ca²⁺ + 2HCO₃⁻', 21, GREEN, SANS, weight='bold'))
    y = footer(b, y + 48, l['c_note'], lang)
    return svg(y, l['c_title'], l['c_note'], ''.join(b), lang)


if __name__ == '__main__':
    os.makedirs(OUT, exist_ok=True)
    for lang, labels in L.items():
        labels = {**labels, 'lang': lang}
        for name, fn in (('timeline', timeline), ('fengcong-fenglin', fengcong_fenglin), ('sea-level', sea_level), ('cave', cave)):
            with open(os.path.join(OUT, f'halong-geology-{name}-{lang}.svg'), 'w', encoding='utf-8') as f:
                f.write(fn(labels))
    print('wrote', len(L) * 4, 'SVG files to', os.path.normpath(OUT))
