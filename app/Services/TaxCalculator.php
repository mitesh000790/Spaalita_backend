<?php

namespace App\Services;

/**
 * Sales tax by the province of supply: GST/HST, using the Canada Revenue Agency rates:
 * https://www.canada.ca/en/revenue-agency/services/tax/businesses/topics/gst-hst-businesses/charge-collect-which-rate.html
 *
 * plus the provincial sales tax of BC, Saskatchewan and Manitoba (PST) and
 * Quebec (QST). Both are calculated on the price without the other tax.
 */
class TaxCalculator
{
    /** Combined GST/HST rate, in percent. Nova Scotia is 14% since April 1, 2025. */
    public const RATES = [
        'AB' => 5,
        'BC' => 5,
        'MB' => 5,
        'NB' => 15,
        'NL' => 15,
        'NS' => 14,
        'NT' => 5,
        'NU' => 5,
        'ON' => 13,
        'PE' => 15,
        'QC' => 5,
        'SK' => 5,
        'YT' => 5,
    ];

    /** Provincial sales tax charged on top of GST, in percent. */
    public const PROVINCIAL_RATES = [
        'BC' => 7,
        'MB' => 7,
        'QC' => 9.975,
        'SK' => 6,
    ];

    private const NAMES = [
        'alberta' => 'AB',
        'britishcolumbia' => 'BC',
        'manitoba' => 'MB',
        'newbrunswick' => 'NB',
        'newfoundland' => 'NL',
        'newfoundlandandlabrador' => 'NL',
        'novascotia' => 'NS',
        'northwestterritories' => 'NT',
        'nunavut' => 'NU',
        'ontario' => 'ON',
        'princeedwardisland' => 'PE',
        'pei' => 'PE',
        'quebec' => 'QC',
        'québec' => 'QC',
        'saskatchewan' => 'SK',
        'yukon' => 'YT',
    ];

    /**
     * The two-letter code for a province given as a code or a name, or null.
     */
    public function provinceCode(mixed $province): ?string
    {
        if (! is_string($province)) {
            return null;
        }

        $key = preg_replace('/[^\p{L}]/u', '', mb_strtolower($province));
        $code = self::NAMES[$key] ?? mb_strtoupper((string) $key);

        return isset(self::RATES[$code]) ? $code : null;
    }

    /**
     * Whether an address country is Canada (an empty country counts as Canada).
     * Supplies shipped outside Canada are not taxed.
     */
    public function isCanada(mixed $country): bool
    {
        if (! is_string($country) || trim($country) === '') {
            return true;
        }

        return in_array(mb_strtolower(trim($country)), ['ca', 'can', 'canada'], true);
    }

    /**
     * Total rate of a province, in percent (GST/HST plus any PST/QST).
     */
    public function rate(string $provinceCode): float
    {
        return (float) (self::RATES[$provinceCode] + (self::PROVINCIAL_RATES[$provinceCode] ?? 0));
    }

    /**
     * The taxes of a province on a taxable amount in cents: GST or HST, then
     * any PST/QST, each rounded to the nearest cent.
     *
     * @return list<array{name: string, rate: float, cents: int}>
     */
    public function breakdown(int $taxableCents, string $provinceCode): array
    {
        $federal = self::RATES[$provinceCode];
        // An HST rate already includes the provincial part
        $rates = [$federal > 5 ? 'HST' : 'GST' => $federal];

        if (isset(self::PROVINCIAL_RATES[$provinceCode])) {
            $rates[$provinceCode === 'QC' ? 'QST' : 'PST'] = self::PROVINCIAL_RATES[$provinceCode];
        }

        $lines = [];

        foreach ($rates as $name => $rate) {
            $lines[] = ['name' => $name, 'rate' => (float) $rate, 'cents' => (int) round(max(0, $taxableCents) * $rate / 100)];
        }

        return $lines;
    }

    /**
     * Total tax in cents on a taxable amount in cents.
     */
    public function taxInCents(int $taxableCents, string $provinceCode): int
    {
        return array_sum(array_column($this->breakdown($taxableCents, $provinceCode), 'cents'));
    }
}
