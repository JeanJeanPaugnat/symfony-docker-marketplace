<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\FilterRepository;
use App\Repository\FollowRepository;
use App\Repository\LikeRepository;

/**
 * Prépare les variables de la page profil, partagée entre
 * "mon profil" (/profile) et le profil public d'un utilisateur (/user/{id}).
 */
final class ProfileViewBuilder
{
    public function __construct(
        private LikeRepository $likeRepository,
        private FilterRepository $filterRepository,
        private FollowRepository $followRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(User $profileUser, ?User $viewer): array
    {
        $likes = $this->likeRepository->findBy(['user_id' => $profileUser]);
        $isOwnProfile = $viewer !== null && $viewer->getId() === $profileUser->getId();

        $isFollowing = false;
        if ($viewer !== null && !$isOwnProfile) {
            $isFollowing = $this->followRepository->findOneBy([
                'follower_id' => $viewer,
                'following_id' => $profileUser,
            ]) !== null;
        }

        return [
            'profileUser' => $profileUser,
            'nblikes' => count($likes),
            'nbFollowers' => count($profileUser->getFollowers()),
            'nbFollowing' => count($profileUser->getFollowing()),
            'filters' => $this->filterRepository->findBy(['user_id' => $profileUser]),
            'filtersLiked' => array_map(fn ($like) => $like->getFilterId(), $likes),
            'isFollowing' => $isFollowing,
            'isOwnProfile' => $isOwnProfile,
        ];
    }
}
