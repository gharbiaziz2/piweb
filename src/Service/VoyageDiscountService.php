<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use App\Entity\Voyage;
use Doctrine\ORM\EntityManagerInterface;

class VoyageDiscountService
{
    private const DISCOUNT_PERCENT = 20;
    private const MIN_DAYS_BEFORE_DEPARTURE = 5;
    private const NOTIFICATION_MARKER = '[VOYAGE_OFFER:%d]';

    public function isEligibleForDiscount(Voyage $voyage, ?\DateTimeInterface $now = null): bool
    {
        $daysUntilDeparture = $this->getDaysUntilDeparture($voyage, $now);

        return $daysUntilDeparture >= 0 && $daysUntilDeparture <= self::MIN_DAYS_BEFORE_DEPARTURE;
    }

    public function getDaysUntilDeparture(Voyage $voyage, ?\DateTimeInterface $now = null): int
    {
        $today = $now instanceof \DateTimeInterface
            ? \DateTimeImmutable::createFromInterface($now)->setTime(0, 0)
            : new \DateTimeImmutable('today');

        $departure = \DateTimeImmutable::createFromInterface($voyage->getDateDepart())->setTime(0, 0);

        return (int) $today->diff($departure)->format('%r%a');
    }

    public function getPricingDetails(Voyage $voyage, ?\DateTimeInterface $now = null): array
    {
        $originalPrice = round((float) $voyage->getPrix(), 2);
        $hasDiscount = $this->isEligibleForDiscount($voyage, $now);
        $discountedPrice = $hasDiscount
            ? round($originalPrice * (1 - (self::DISCOUNT_PERCENT / 100)), 2)
            : $originalPrice;

        return [
            'hasDiscount' => $hasDiscount,
            'discountPercent' => self::DISCOUNT_PERCENT,
            'originalPrice' => $originalPrice,
            'discountedPrice' => $discountedPrice,
            'daysUntilDeparture' => $this->getDaysUntilDeparture($voyage, $now),
        ];
    }

    public function ensureAdminNotifications(EntityManagerInterface $em): int
    {
        $createdCount = 0;
        $admins = $em->getRepository(User::class)->findBy(['role' => 'ADMIN']);
        $voyages = $em->getRepository(Voyage::class)->findBy(['statut' => 'visible']);

        foreach ($voyages as $voyage) {
            $pricing = $this->getPricingDetails($voyage);

            if (!$pricing['hasDiscount']) {
                continue;
            }

            foreach ($admins as $admin) {
                if ($this->hasOfferNotification($em, $admin, $voyage->getIdVoyage())) {
                    continue;
                }

                $notification = new Notification();
                $notification
                    ->setUser($admin)
                    ->setMessage($this->buildOfferNotificationMessage($voyage, $pricing))
                    ->setDateCreation(new \DateTimeImmutable())
                    ->setLu(false);

                $em->persist($notification);
                $createdCount++;
            }
        }

        if ($createdCount > 0) {
            $em->flush();
        }

        return $createdCount;
    }

    public function buildOfferNotificationMessage(Voyage $voyage, array $pricing): string
    {
        return sprintf(
            'Offre voyage %s %s: remise de %d%% active, %.2f TND au lieu de %.2f TND, depart dans %d jour(s).',
            $this->buildNotificationMarker($voyage->getIdVoyage()),
            $voyage->getTypeVoyage(),
            self::DISCOUNT_PERCENT,
            $pricing['discountedPrice'],
            $pricing['originalPrice'],
            $pricing['daysUntilDeparture']
        );
    }

    public function extractVoyageIdFromNotification(string $message): ?int
    {
        if (preg_match('/\[VOYAGE_OFFER:(\d+)\]/', $message, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    private function hasOfferNotification(EntityManagerInterface $em, User $admin, int $voyageId): bool
    {
        $notification = $em->getRepository(Notification::class)->createQueryBuilder('n')
            ->andWhere('n.user = :user')
            ->andWhere('n.message LIKE :marker')
            ->setParameter('user', $admin)
            ->setParameter('marker', '%' . $this->buildNotificationMarker($voyageId) . '%')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $notification !== null;
    }

    private function buildNotificationMarker(int $voyageId): string
    {
        return sprintf(self::NOTIFICATION_MARKER, $voyageId);
    }
}
