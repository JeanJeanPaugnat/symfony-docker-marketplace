<?php

namespace App\Entity;

use App\Entity\Filter;
use App\Entity\User;
use App\Repository\LikeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LikeRepository::class)]
#[ORM\Table(name: '`like`')]
#[ORM\UniqueConstraint(name: 'UNIQ_LIKE_USER_FILTER', columns: ['user_id_id', 'filter_id_id'])]
#[ORM\Index(name: 'IDX_LIKE_FILTER', columns: ['filter_id_id'])]
class Like
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\ManyToOne(inversedBy: 'likes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user_id = null;

    #[ORM\ManyToOne(inversedBy: 'likes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Filter $filter_id = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getUserId(): ?User
    {
        return $this->user_id;
    }

    public function setUserId(?User $user_id): static
    {
        if ($this->user_id === $user_id) {
            return $this;
        }

        $previousUser = $this->user_id;
        $this->user_id = $user_id;
        $previousUser?->getLikes()->removeElement($this);

        if ($user_id !== null && !$user_id->getLikes()->contains($this)) {
            $user_id->addLike($this);
        }

        return $this;
    }

    public function getFilterId(): ?Filter
    {
        return $this->filter_id;
    }

    public function setFilterId(?Filter $filter_id): static
    {
        if ($this->filter_id === $filter_id) {
            return $this;
        }

        $previousFilter = $this->filter_id;
        $this->filter_id = $filter_id;
        $previousFilter?->getLikes()->removeElement($this);

        if ($filter_id !== null && !$filter_id->getLikes()->contains($this)) {
            $filter_id->addLike($this);
        }

        return $this;
    }
}
