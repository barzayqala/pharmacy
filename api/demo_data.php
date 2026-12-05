<?php
declare(strict_types=1);

function demo_dataset(): array
{
    static $dataset;
    if (isset($dataset)) {
        return $dataset;
    }

    $json = file_get_contents(__DIR__ . '/../demo-data.json');
    if ($json === false) {
        throw new RuntimeException('Could not read the public demo data.');
    }

    $dataset = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (
        !is_array($dataset) ||
        !isset($dataset['products'], $dataset['expired_batches'], $dataset['sales']) ||
        !is_array($dataset['products']) ||
        !is_array($dataset['expired_batches']) ||
        !is_array($dataset['sales'])
    ) {
        throw new UnexpectedValueException('The public demo data is invalid.');
    }

    return $dataset;
}

function demo_products(): array
{
    return demo_dataset()['products'];
}

function demo_expired_batches(): array
{
    return demo_dataset()['expired_batches'];
}

function demo_sales(): array
{
    $today = new DateTimeImmutable('today');
    return array_map(static function (array $sale) use ($today): array {
        if (isset($sale['sale_date']) && is_string($sale['sale_date'])) {
            $saleDate = DateTimeImmutable::createFromFormat('!Y-m-d', $sale['sale_date']);
            if ($saleDate === false || $saleDate->format('Y-m-d') !== $sale['sale_date']) {
                throw new UnexpectedValueException('The public demo sale date is invalid.');
            }
            unset($sale['days_ago']);
            return $sale;
        }

        $daysAgo = $sale['days_ago'] ?? null;
        if (!is_int($daysAgo) || $daysAgo < 0) {
            throw new UnexpectedValueException('The public demo sale date is invalid.');
        }

        $sale['sale_date'] = $today->modify("-{$daysAgo} days")->format('Y-m-d');
        unset($sale['days_ago']);
        return $sale;
    }, demo_dataset()['sales']);
}
