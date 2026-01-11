<?php

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'orders')]
class Order
{
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_CONFIRMED = 'CONFIRMED';
    public const STATUS_SHIPPED = 'SHIPPED';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\PositiveOrZero]
    private string $total = '0.00';

    #[ORM\Column(length: 120)]
    private string $shippingFullName = '';

    #[ORM\Column(length: 30)]
    private string $shippingPhone = '';

    #[ORM\Column(length: 180)]
    private string $shippingStreet = '';

    #[ORM\Column(length: 80)]
    private string $shippingCity = '';

    #[ORM\Column(length: 20)]
    private string $shippingZip = '';

    #[ORM\Column(length: 80)]
    private string $shippingCountry = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderItem::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getTotal(): string
    {
        return $this->total;
    }

    public function setTotal(string $total): self
    {
        $this->total = $total;

        return $this;
    }

    public function getShippingFullName(): string
    {
        return $this->shippingFullName;
    }

    public function setShippingFullName(string $shippingFullName): self
    {
        $this->shippingFullName = $shippingFullName;

        return $this;
    }

    public function getShippingPhone(): string
    {
        return $this->shippingPhone;
    }

    public function setShippingPhone(string $shippingPhone): self
    {
        $this->shippingPhone = $shippingPhone;

        return $this;
    }

    public function getShippingStreet(): string
    {
        return $this->shippingStreet;
    }

    public function setShippingStreet(string $shippingStreet): self
    {
        $this->shippingStreet = $shippingStreet;

        return $this;
    }

    public function getShippingCity(): string
    {
        return $this->shippingCity;
    }

    public function setShippingCity(string $shippingCity): self
    {
        $this->shippingCity = $shippingCity;

        return $this;
    }

    public function getShippingZip(): string
    {
        return $this->shippingZip;
    }

    public function setShippingZip(string $shippingZip): self
    {
        $this->shippingZip = $shippingZip;

        return $this;
    }

    public function getShippingCountry(): string
    {
        return $this->shippingCountry;
    }

    public function setShippingCountry(string $shippingCountry): self
    {
        $this->shippingCountry = $shippingCountry;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(OrderItem $item): self
    {
        if (false === $this->items->contains($item)) {
            $this->items->add($item);
            $item->setOrder($this);
        }

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('#%s - %s', $this->id, $this->user?->getEmail() ?? 'Guest');
    }
}
