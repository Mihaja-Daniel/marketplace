<?php
namespace App\Service;

use App\Entity\Demande;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/** Protection du portefeuille : code de sécurité (PIN), délai après changement sensible, plafond de retrait. */
class SecuriteService
{
    public const PIN_MAX_ESSAIS = 5;
    public const BLOCAGE_MINUTES = 15;
    /** Retraits suspendus après un changement de mot de passe / code / email (0 pour désactiver). */
    public const DELAI_APRES_CHANGEMENT_HEURES = 24;
    /** Total maximal de retraits demandés sur 24 h glissantes (Ar). */
    public const PLAFOND_JOUR = 2000000;

    public function __construct(private EntityManagerInterface $em) {}

    public function definirPin(User $u, string $pin): void
    {
        if (!preg_match('/^\d{4,6}$/', $pin)) {
            throw new \InvalidArgumentException('Le code de sécurité doit contenir 4 à 6 chiffres.');
        }
        $existait = $u->pinHash !== null;
        $u->pinHash = password_hash($pin, PASSWORD_DEFAULT);
        $u->pinEchecs = 0;
        $u->pinBloqueJusqua = null;
        if ($existait) {
            $u->securiteChangeeLe = new \DateTimeImmutable();
        }
        $this->em->flush();
    }

    public function verifierPin(User $u, string $pin): void
    {
        if ($u->pinHash === null) {
            throw new \InvalidArgumentException('Définissez d\'abord votre code de sécurité dans « Mon compte ».');
        }
        $now = new \DateTimeImmutable();
        if ($u->pinBloqueJusqua && $u->pinBloqueJusqua > $now) {
            $min = (int) ceil(($u->pinBloqueJusqua->getTimestamp() - $now->getTimestamp()) / 60);
            throw new \InvalidArgumentException('Code de sécurité bloqué suite à trop d\'erreurs. Réessayez dans '.$min.' min.');
        }
        if (!password_verify($pin, $u->pinHash)) {
            $u->pinEchecs++;
            if ($u->pinEchecs >= self::PIN_MAX_ESSAIS) {
                $u->pinBloqueJusqua = $now->modify('+'.self::BLOCAGE_MINUTES.' minutes');
                $u->pinEchecs = 0;
                $msg = 'Trop d\'erreurs : les retraits sont bloqués pendant '.self::BLOCAGE_MINUTES.' minutes.';
            } else {
                $msg = 'Code de sécurité incorrect ('.(self::PIN_MAX_ESSAIS - $u->pinEchecs).' essai(s) restant(s)).';
            }
            $this->em->flush(); // on enregistre l'échec avant de refuser
            throw new \InvalidArgumentException($msg);
        }
        if ($u->pinEchecs > 0) {
            $u->pinEchecs = 0;
            $this->em->flush();
        }
    }

    /** Refuse le retrait si un changement sensible est trop récent ou si le plafond journalier est dépassé. */
    public function verifierRetraitAutorise(User $u, float $montant): void
    {
        if ($fin = $this->finSuspension($u)) {
            throw new \InvalidArgumentException(
                'Par sécurité, les retraits sont suspendus jusqu\'au '.$fin->format('d/m/Y à H:i')
                .' (suite à une modification de votre mot de passe, code ou email).'
            );
        }
        $reste = self::PLAFOND_JOUR - $this->retireSur24h($u);
        if ($montant > $reste) {
            throw new \InvalidArgumentException(
                'Plafond de retrait atteint : '.number_format(max(0, $reste), 0, ',', ' ').' Ar restants sur 24 h (maximum '
                .number_format(self::PLAFOND_JOUR, 0, ',', ' ').' Ar).'
            );
        }
    }

    private function finSuspension(User $u): ?\DateTimeImmutable
    {
        if (!$u->securiteChangeeLe || self::DELAI_APRES_CHANGEMENT_HEURES <= 0) {
            return null;
        }
        $fin = $u->securiteChangeeLe->modify('+'.self::DELAI_APRES_CHANGEMENT_HEURES.' hours');
        return $fin > new \DateTimeImmutable() ? $fin : null;
    }

    private function retireSur24h(User $u): float
    {
        return (float) $this->em->createQuery(
            'SELECT COALESCE(SUM(d.montant), 0) FROM '.Demande::class.' d
             WHERE d.user = :u AND d.type = :t AND d.statut IN (:s) AND d.dateDemande >= :depuis'
        )->setParameter('u', $u)->setParameter('t', Demande::RETRAIT)
         ->setParameter('s', [Demande::EN_ATTENTE, Demande::VALIDEE])
         ->setParameter('depuis', new \DateTimeImmutable('-24 hours'))->getSingleScalarResult();
    }

    public function statut(User $u): array
    {
        $now = new \DateTimeImmutable();
        return [
            'pinDefini' => $u->pinHash !== null,
            'pinBloqueJusqua' => ($u->pinBloqueJusqua && $u->pinBloqueJusqua > $now) ? $u->pinBloqueJusqua->format('d/m/Y H:i') : null,
            'retraitSuspenduJusqua' => $this->finSuspension($u)?->format('d/m/Y H:i'),
            'plafondJour' => self::PLAFOND_JOUR,
            'plafondRestant' => max(0, self::PLAFOND_JOUR - $this->retireSur24h($u)),
            'delaiHeures' => self::DELAI_APRES_CHANGEMENT_HEURES,
            'pinMaxEssais' => self::PIN_MAX_ESSAIS,
        ];
    }
}
