<?php

declare(strict_types=1);

/*
 * This file is part of the Geocoder package.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @license    MIT License
 */

namespace Geocoder\Provider\Woosmap\Model;

use Geocoder\Model\Address;
use Geocoder\Model\AdminLevel;
use Geocoder\Model\AdminLevelCollection;

final class WoosmapAddress extends Address
{
    private ?string $id = null;
    private ?string $locationType = null;
    private array $resultType = [];
    private ?string $formattedAddress = null;
    private ?string $county = null;
    private ?string $political = null;
    private ?string $state = null;
    private ?AdminLevelCollection $subLocalityLevels = null;
    private bool $partialMatch = false;

    public function withId(?string $id = null): self
    {
        $new = clone $this;
        $new->id = $id;

        return $new;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function withLocationType(?string $locationType = null): self
    {
        $new = clone $this;
        $new->locationType = $locationType;

        return $new;
    }

    public function getLocationType(): ?string
    {
        return $this->locationType;
    }

    public function getResultType(): array
    {
        return $this->resultType;
    }

    public function withResultType(array $resultType): self
    {
        $new = clone $this;
        $new->resultType = $resultType;

        return $new;
    }

    public function getFormattedAddress(): ?string
    {
        return $this->formattedAddress;
    }

    public function withFormattedAddress(?string $formattedAddress = null): self
    {
        $new = clone $this;
        $new->formattedAddress = $formattedAddress;

        return $new;
    }

    public function getCounty(): ?string
    {
        return $this->county;
    }

    public function withCounty(?string $county = null): self
    {
        $new = clone $this;
        $new->county = $county;

        return $new;
    }

    public function getState(): ?string
    {
        return $this->state;
    }

    public function withState(?string $state = null): self
    {
        $new = clone $this;
        $new->state = $state;

        return $new;
    }

    public function getPolitical(): ?string
    {
        return $this->political;
    }

    public function withPolitical(?string $political = null): self
    {
        $new = clone $this;
        $new->political = $political;

        return $new;
    }

    public function getSubLocalityLevels(): AdminLevelCollection
    {
        return $this->subLocalityLevels ?? new AdminLevelCollection();
    }

    public function withSubLocalityLevels(array $subLocalityLevel): self
    {
        $subLocalityLevels = [];
        foreach ($subLocalityLevel as $level) {
            if (empty($level['level'])) {
                continue;
            }

            $name = $level['name'] ?? $level['code'] ?? '';
            if (empty($name)) {
                continue;
            }

            $subLocalityLevels[] = new AdminLevel($level['level'], $name, $level['code'] ?? null);
        }

        $subLocalityLevels = array_unique($subLocalityLevels);

        $new = clone $this;
        $new->subLocalityLevels = new AdminLevelCollection($subLocalityLevels);

        return $new;
    }

    public function isPartialMatch(): bool
    {
        return $this->partialMatch;
    }

    public function withPartialMatch(bool $partialMatch): self
    {
        $new = clone $this;
        $new->partialMatch = $partialMatch;

        return $new;
    }
}
