<?php

namespace App\Support;

/**
 * Lightweight inline SVG product illustrations, used whenever a product
 * or category has no photo yet. Zero network requests.
 */
class Art
{
    private static int $uid = 0;

    public static function svg(?string $type, string $class = 'art'): string
    {
        $u = 'a'.(self::$uid++);
        $V = '#EF233C';
        $R = '#3B4150';
        $L = '#DFE5EB';
        // Flat colours only (no gradients): each "fill id" just maps to one solid colour.
        $fills = [];
        $g = function ($id, $a, $b) use (&$fills, $u) {
            $fills[$u.$id] = $a;

            return '';
        };

        $fans = '';
        foreach ([56, 100, 144] as $x) {
            $fans .= "<circle cx=\"{$x}\" cy=\"74\" r=\"25\" fill=\"url(#{$u}f)\" stroke=\"#4f5663\" stroke-width=\"2\"/><circle cx=\"{$x}\" cy=\"74\" r=\"7\" fill=\"{$V}\"/>";
            foreach ([0, 60, 120, 180, 240, 300] as $r) {
                $fans .= "<path d=\"M{$x} 66 q 9 -6 4 -16\" stroke=\"#7a828f\" stroke-width=\"3\" fill=\"none\" transform=\"rotate({$r} {$x} 74)\"/>";
            }
        }
        $rings = '';
        foreach ([40, 80, 120] as $y) {
            $rings .= "<circle cx=\"91\" cy=\"{$y}\" r=\"17\" fill=\"none\" stroke=\"url(#{$u}r)\" stroke-width=\"4\"/><circle cx=\"91\" cy=\"{$y}\" r=\"5\" fill=\"#363b45\"/>";
        }
        $keys = '';
        for ($r = 0; $r < 4; $r++) {
            for ($c = 0; $c < 13; $c++) {
                $fill = ($r + $c) % 7 === 0 ? $L : '#3d434e';
                $keys .= '<rect x="'.(18 + $c * 13).'" y="'.(51 + $r * 13).'" width="10" height="10" rx="2" fill="'.$fill.'"/>';
            }
        }
        $pins = '';
        for ($i = 0; $i < 9; $i++) {
            $pins .= '<rect x="172" y="'.(59 + $i * 5).'" width="12" height="2.5" fill="#c9a24a"/>';
        }

        $contacts = '';
        for ($i = 0; $i < 30; $i++) {
            if ($i !== 14) { // the key notch
                $contacts .= '<rect x="'.(25 + $i * 5).'" y="104" width="3" height="8" fill="#c9a24a"/>';
            }
        }
        $chips = '';
        foreach ([30, 66, 102, 138] as $x) {
            $chips .= "<rect x=\"{$x}\" y=\"64\" width=\"30\" height=\"30\" rx=\"2\" fill=\"#111217\"/>";
        }
        $cells = '';
        foreach ([24, 64, 104, 144] as $x) {
            $cells .= "<rect x=\"{$x}\" y=\"64\" width=\"34\" height=\"32\" rx=\"4\" fill=\"#363b45\"/>";
        }
        $blades = '';
        foreach ([0, 45, 90, 135, 180, 225, 270, 315] as $r) {
            $blades .= "<path d=\"M88 68 q 16 -4 22 -26\" stroke=\"#7a828f\" stroke-width=\"6\" stroke-linecap=\"round\" fill=\"none\" transform=\"rotate({$r} 88 80)\"/>";
        }
        $fins = '';
        for ($i = 0; $i < 7; $i++) {
            $fins .= '<rect x="'.(154 + $i * 4).'" y="44" width="2" height="42" fill="#7a828f"/>';
        }

        $shapes = [
            'laptop' => fn () => "<defs>{$g('s', $V, $R)}{$g('b', '#2a2d34', '#16181d')}</defs><rect x=\"38\" y=\"18\" width=\"124\" height=\"82\" rx=\"6\" fill=\"#111217\"/><rect x=\"43\" y=\"23\" width=\"114\" height=\"72\" rx=\"3\" fill=\"url(#{$u}s)\"/><path d=\"M43 80 L80 52 L102 70 L125 44 L157 72 V95 H43Z\" fill=\"#111217\" opacity=\".35\"/><path d=\"M22 104 H178 L170 118 H30Z\" fill=\"url(#{$u}b)\"/><rect x=\"86\" y=\"104\" width=\"28\" height=\"4\" rx=\"2\" fill=\"#4f5663\"/>",
            'macbook' => fn () => "<defs>{$g('s', $V, $R)}{$g('b', '#e4e7ee', '#a9afbd')}</defs><rect x=\"40\" y=\"20\" width=\"120\" height=\"80\" rx=\"7\" fill=\"#1a1d24\"/><rect x=\"45\" y=\"25\" width=\"110\" height=\"70\" rx=\"3\" fill=\"url(#{$u}s)\"/><circle cx=\"120\" cy=\"50\" r=\"28\" fill=\"#fff\" opacity=\".14\"/><path d=\"M20 103 H180 Q178 114 168 114 H32 Q22 114 20 103Z\" fill=\"url(#{$u}b)\"/><rect x=\"84\" y=\"103\" width=\"32\" height=\"3\" rx=\"1.5\" fill=\"#8b91a0\"/>",
            'gpu' => fn () => "<defs>{$g('b', '#363b45', '#16181d')}{$g('f', '#262a31', '#0a0b0e')}</defs><rect x=\"14\" y=\"34\" width=\"172\" height=\"76\" rx=\"10\" fill=\"url(#{$u}b)\"/><rect x=\"14\" y=\"34\" width=\"172\" height=\"6\" rx=\"3\" fill=\"{$L}\"/>{$fans}<rect x=\"40\" y=\"110\" width=\"90\" height=\"8\" rx=\"2\" fill=\"#c9a24a\"/><rect x=\"178\" y=\"40\" width=\"8\" height=\"64\" rx=\"2\" fill=\"#9aa3ae\"/>",
            'monitor' => fn () => "<defs>{$g('s', $V, $R)}{$g('st', '#363b45', '#16181d')}</defs><rect x=\"18\" y=\"14\" width=\"164\" height=\"98\" rx=\"6\" fill=\"#111217\"/><rect x=\"23\" y=\"19\" width=\"154\" height=\"88\" rx=\"3\" fill=\"url(#{$u}s)\"/><path d=\"M23 90 L60 64 L88 82 L120 50 L177 92 V107 H23Z\" fill=\"#111217\" opacity=\".3\"/><circle cx=\"140\" cy=\"38\" r=\"10\" fill=\"#fff\" opacity=\".5\"/><path d=\"M92 112 H108 L112 136 H88Z\" fill=\"url(#{$u}st)\"/><rect x=\"66\" y=\"134\" width=\"68\" height=\"8\" rx=\"4\" fill=\"url(#{$u}st)\"/>",
            'case' => fn () => "<defs>{$g('b', '#262a31', '#0a0b0e')}{$g('r', $L, $R)}</defs><rect x=\"52\" y=\"8\" width=\"96\" height=\"144\" rx=\"8\" fill=\"url(#{$u}b)\"/><rect x=\"60\" y=\"16\" width=\"62\" height=\"128\" rx=\"4\" fill=\"#121419\" stroke=\"#363b45\"/>{$rings}<rect x=\"128\" y=\"20\" width=\"12\" height=\"4\" rx=\"2\" fill=\"{$L}\"/>",
            'keyboard' => fn () => "<defs>{$g('b', '#262a31', '#0a0b0e')}</defs><g transform=\"translate(100 80) skewX(-12) translate(-100 -80)\"><rect x=\"10\" y=\"44\" width=\"180\" height=\"70\" rx=\"10\" fill=\"url(#{$u}b)\"/>{$keys}<rect x=\"57\" y=\"103\" width=\"80\" height=\"6\" rx=\"2\" fill=\"#3d434e\"/><rect x=\"10\" y=\"112\" width=\"180\" height=\"3\" fill=\"{$R}\" opacity=\".8\"/></g>",
            'mouse' => fn () => "<defs>{$g('b', '#363b45', '#0a0b0e')}{$g('r', $L, $R)}</defs><path d=\"M100 14 C140 14 150 50 150 90 C150 130 128 148 100 148 C72 148 50 130 50 90 C50 50 60 14 100 14Z\" fill=\"url(#{$u}b)\"/><path d=\"M100 14 V64\" stroke=\"#0a0b0e\" stroke-width=\"3\"/><rect x=\"95\" y=\"30\" width=\"10\" height=\"20\" rx=\"5\" fill=\"{$L}\"/><path d=\"M55 100 C60 130 80 146 100 146 C120 146 140 130 145 100\" stroke=\"url(#{$u}r)\" stroke-width=\"4\" fill=\"none\"/>",
            'headphones' => fn () => "<defs>{$g('b', '#363b45', '#0a0b0e')}</defs><path d=\"M40 96 V80 a60 60 0 0 1 120 0 V96\" stroke=\"url(#{$u}b)\" stroke-width=\"12\" fill=\"none\" stroke-linecap=\"round\"/><rect x=\"24\" y=\"82\" width=\"38\" height=\"58\" rx=\"16\" fill=\"url(#{$u}b)\"/><rect x=\"138\" y=\"82\" width=\"38\" height=\"58\" rx=\"16\" fill=\"url(#{$u}b)\"/><rect x=\"30\" y=\"92\" width=\"6\" height=\"38\" rx=\"3\" fill=\"{$R}\"/><rect x=\"164\" y=\"92\" width=\"6\" height=\"38\" rx=\"3\" fill=\"{$R}\"/>",
            'ssd' => fn () => "<defs>{$g('b', '#2a2d34', '#0a0b0e')}</defs><g transform=\"rotate(-14 100 80)\"><rect x=\"16\" y=\"56\" width=\"168\" height=\"48\" rx=\"4\" fill=\"url(#{$u}b)\"/><rect x=\"40\" y=\"64\" width=\"44\" height=\"32\" rx=\"2\" fill=\"#3d434e\"/><rect x=\"92\" y=\"64\" width=\"44\" height=\"32\" rx=\"2\" fill=\"#3d434e\"/><rect x=\"142\" y=\"68\" width=\"26\" height=\"24\" rx=\"2\" fill=\"{$L}\"/>{$pins}<circle cx=\"22\" cy=\"80\" r=\"4\" fill=\"#0a0b0e\" stroke=\"#9aa3ae\"/></g>",
            'ram' => fn () => "<rect x=\"20\" y=\"50\" width=\"160\" height=\"56\" rx=\"4\" fill=\"#2a2d34\"/><rect x=\"20\" y=\"50\" width=\"160\" height=\"7\" rx=\"3\" fill=\"{$V}\"/>{$chips}{$contacts}",
            'battery' => fn () => "<rect x=\"16\" y=\"56\" width=\"168\" height=\"48\" rx=\"8\" fill=\"#262a31\"/>{$cells}<rect x=\"184\" y=\"70\" width=\"8\" height=\"20\" rx=\"2\" fill=\"#9aa3ae\"/><path d=\"M84 66 l-10 16 h9 l-4 14 l15 -18 h-9 z\" fill=\"{$V}\"/>",
            'charger' => fn () => "<path d=\"M100 96 C100 132 40 118 40 148\" stroke=\"#363b45\" stroke-width=\"5\" fill=\"none\" stroke-linecap=\"round\"/><path d=\"M140 66 C168 66 166 38 180 30\" stroke=\"#363b45\" stroke-width=\"5\" fill=\"none\" stroke-linecap=\"round\"/><rect x=\"174\" y=\"14\" width=\"16\" height=\"20\" rx=\"3\" fill=\"#111217\"/><rect x=\"60\" y=\"40\" width=\"80\" height=\"56\" rx=\"10\" fill=\"#262a31\"/><rect x=\"70\" y=\"50\" width=\"40\" height=\"4\" rx=\"2\" fill=\"#4f5663\"/><circle cx=\"128\" cy=\"52\" r=\"4\" fill=\"{$V}\"/>",
            'screen' => fn () => "<rect x=\"20\" y=\"22\" width=\"160\" height=\"98\" rx=\"3\" fill=\"#111217\"/><rect x=\"25\" y=\"27\" width=\"150\" height=\"88\" fill=\"{$V}\"/><path d=\"M25 98 L62 70 L90 88 L122 56 L175 100 V115 H25Z\" fill=\"#111217\" opacity=\".3\"/><rect x=\"86\" y=\"120\" width=\"28\" height=\"18\" rx=\"2\" fill=\"#c9a24a\"/>",
            'fan' => fn () => "<rect x=\"30\" y=\"30\" width=\"124\" height=\"100\" rx=\"18\" fill=\"#262a31\"/><rect x=\"150\" y=\"40\" width=\"34\" height=\"50\" rx=\"4\" fill=\"#363b45\"/>{$fins}<circle cx=\"88\" cy=\"80\" r=\"42\" fill=\"#16181d\"/>{$blades}<circle cx=\"88\" cy=\"80\" r=\"12\" fill=\"{$V}\"/>",
        ];

        $svg = ($shapes[$type] ?? $shapes['laptop'])();
        $svg = str_replace('<defs></defs>', '', $svg);
        $svg = preg_replace_callback('/url\(#(\w+)\)/', fn ($m) => $fills[$m[1]] ?? 'currentColor', $svg);

        return '<svg class="'.e($class).'" viewBox="0 0 200 160" aria-hidden="true">'.$svg.'</svg>';
    }
}
