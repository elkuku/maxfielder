<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MaxfieldRepository;
use App\Type\AgentKeyInfo;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\ManyToOne;
use Elkuku\MaxfieldParser\Type\Waypoint;
use stdClass;

#[Entity(repositoryClass: MaxfieldRepository::class)]
class Maxfield
{
    #[Column, Id, GeneratedValue(strategy: 'SEQUENCE')]
    private ?int $id = null;

    #[Column(type: Types::STRING, length: 150)]
    private ?string $name = null;

    #[Column(length: 255, nullable: true)]
    private ?string $path = null;

    #[ManyToOne(targetEntity: User::class, inversedBy: 'maxfields')]
    #[JoinColumn(nullable: false)]
    private ?User $owner = null;

    /**
     * @var array<string, array<Waypoint|stdClass>>|null
     */
    #[Column(type: Types::JSON, nullable: true)]
    private ?array $jsonData = null;

    /**
     * @var array<int, array{keys?: array<AgentKeyInfo>, current_point?: string, farm_done?: array<int>}>|null
     */
    #[Column(type: Types::JSON, nullable: true)]
    private ?array $userData = null;

    /**
     * @var array<string, int>|null
     */
    #[Column(type: Types::JSON, nullable: true)]
    private ?array $planResults = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): self
    {
        $this->owner = $owner;

        return $this;
    }

    /**
     * @return array<string, array<Waypoint|stdClass>>|null
     */
    public function getJsonData(): ?array
    {
        return $this->jsonData;
    }

    /**
     * @param array<string, array<Waypoint|stdClass>> $jsonData
     */
    public function setJsonData(array $jsonData): self
    {
        $this->jsonData = $jsonData;

        return $this;
    }

    /**
     * @return array<int, array{keys?: array<AgentKeyInfo>, current_point?: string, farm_done?: array<int>}>|null
     */
    public function getUserData(): ?array
    {
        return $this->userData;
    }

    /**
     * @param array<int, array{keys?: array<AgentKeyInfo>, current_point?: string, farm_done?: array<int>}> $userData
     */
    public function setUserData(array $userData): self
    {
        $this->userData = $userData;

        return $this;
    }

    /**
     * @return array<string, int>|null
     */
    public function getPlanResults(): ?array
    {
        return $this->planResults;
    }

    /**
     * @param array<string, int>|null $planResults
     */
    public function setPlanResults(?array $planResults): static
    {
        $this->planResults = $planResults;

        return $this;
    }

    /**
     * @param AgentKeyInfo[] $userKeys
     */
    public function setUserKeysWithUser(array $userKeys, int $user): self
    {
        $this->initUserData($user);
        $this->userData[$user]['keys'] = $userKeys;

        return $this;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function setPath(?string $path): self
    {
        $this->path = $path;

        return $this;
    }

    public function setCurrentPointWithUser(string $currentPoint, int $user): self
    {
        $this->initUserData($user);
        $this->userData[$user]['current_point'] = $currentPoint;

        return $this;
    }

    /**
     * @param array<int> $farmDone
     */
    public function setFarmDoneWithUser(array $farmDone, int $user): self
    {
        $this->initUserData($user);
        $this->userData[$user]['farm_done'] = $farmDone;

        return $this;
    }

    private function initUserData(int $user): void
    {
        if (null === $this->userData || [] === $this->userData) {
            $this->userData = [];
        }

        $this->userData[$user] ??= [];
    }
}
