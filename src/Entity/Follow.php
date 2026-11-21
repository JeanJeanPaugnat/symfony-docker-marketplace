<?php

namespace App\Entity;


use App\Entity\User;
use App\Repository\FollowRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FollowRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_FOLLOW_FOLLOWER_FOLLOWING', columns: ['follower_id_id', 'following_id_id'])]
class Follow
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\ManyToOne(inversedBy: 'following')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $follower_id = null;

    #[ORM\ManyToOne(inversedBy: 'followers')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $following_id = null;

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

    public function getFollowerId(): ?User
    {
        return $this->follower_id;
    }

    public function setFollowerId(?User $follower_id): static
    {
        $this->follower_id = $follower_id;

        return $this;
    }

    public function getFollowingId(): ?User
    {
        return $this->following_id;
    }

    public function setFollowingId(?User $following_id): static
    {
        $this->following_id = $following_id;

        return $this;
    }
}
