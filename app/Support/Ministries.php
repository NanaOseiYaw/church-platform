<?php

namespace App\Support;

/**
 * The ministries shown on the public site: the five ministries found across
 * The Church of Pentecost worldwide (see thecopglobal.org/ministries).
 *
 * Hard-coded on purpose (owner's decision, 2026-11-30): a ministry is a public
 * movement with its own page, not the same thing as a Department in the
 * dashboard (an organisational unit with members and attendance). So this list
 * does not read from Department, and nothing here is editable in Settings.
 *
 * Summaries are short descriptions of each ministry's purpose in our own
 * words. Local details — when and where it meets, who leads it, a contact and
 * a photo — are null until the church supplies them; a page shows only what is
 * filled in, never a placeholder (PRODUCT.md, "only true things").
 *
 * Photos: put a JPEG at public/images/ministries/{slug}.jpg and it is used
 * automatically on the cards and the ministry's page.
 */
class Ministries
{
    /** @var array<int, array<string, mixed>> */
    private const LIST = [
        [
            'slug'      => 'men',
            'name'      => "Men's Ministry",
            'shortName' => 'PEMEM',
            'icon'      => 'users',
            'summary'   => 'Equipping men to lead with faith at home, in the church and in their community.',
            'meets'     => null,
            'leader'    => null,
            'contact'   => null,
        ],
        [
            'slug'      => 'women',
            'name'      => "Women's Ministry",
            'shortName' => null,
            'icon'      => 'heart',
            'summary'   => 'A fellowship where women pray together, grow as disciples and serve with purpose.',
            'meets'     => null,
            'leader'    => null,
            'contact'   => null,
        ],
        [
            // Youth already has a full page of its own (YouthController).
            'slug'      => 'youth',
            'name'      => 'Youth Ministry', // PENSA left out for now (church, 2026-12-22)
            'shortName' => null,
            // Call and answer: "Youth!" is called before each line. Given by the church, 2026-12-22.
            'slogan'    => ['Arise and shine!', 'Remember your Creator now!', 'This is our time!'],
            'ages'      => '13–30', // confirmed by the church, 2026-12-22
            'icon'      => 'zap',
            'summary'   => 'Reaching young people and students, and helping them grow into Christ-centred leaders.',
            'meets'     => null,
            'leader'    => null,
            'contact'   => null,
        ],
        [
            'slug'      => 'children',
            'name'      => "Children's Ministry",
            'shortName' => null,
            'icon'      => 'star',
            'summary'   => 'Helping children know Jesus and grow in faith, with teaching made for their age.',
            'meets'     => null,
            'leader'    => null,
            'contact'   => null,
        ],
        [
            'slug'      => 'evangelism',
            'name'      => 'Evangelism Ministry',
            'shortName' => null,
            'icon'      => 'globe',
            'summary'   => 'Mobilising the whole church to share the gospel and build up those who believe.',
            'meets'     => null,
            'leader'    => null,
            'contact'   => null,
        ],
    ];

    /** Every ministry, in display order, with its page link and photo. */
    public static function all(): array
    {
        return array_map(fn (array $m) => self::present($m), self::LIST);
    }

    /** One ministry by slug, or null. */
    public static function find(string $slug): ?array
    {
        foreach (self::LIST as $m) {
            if ($m['slug'] === $slug) {
                return self::present($m);
            }
        }

        return null;
    }

    /** Slugs that have a generic ministry page (Youth has its own). */
    public static function pageSlugs(): array
    {
        return array_values(array_filter(
            array_column(self::LIST, 'slug'),
            fn (string $slug) => $slug !== 'youth',
        ));
    }

    private static function present(array $m): array
    {
        $photo = "images/ministries/{$m['slug']}.jpg";

        return $m + [
            'href'  => $m['slug'] === 'youth' ? '/ministries/youth' : "/ministries/{$m['slug']}",
            'image' => is_file(public_path($photo)) ? '/' . $photo : null,
        ];
    }
}
