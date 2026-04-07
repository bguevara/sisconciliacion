<?php

namespace App\Repository;

use App\Entity\DepositorRecord;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DepositorRecord>
 */
class DepositorRecordRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DepositorRecord::class);
    }

    public function add(DepositorRecord $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @param DepositorRecord $entity
     * @param bool $flush
     */
    public function remove(DepositorRecord $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }


    /**
     * Busca los movimientos asociados a un Control o Cédula específica.
     */
    public function findByControlOrCedula(string $query): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.nroControl = :val OR d.cedulaRif = :val')
            ->setParameter('val', $query)
            ->getQuery()
            ->getResult();
    }

    public function findByFilters(?string $bancoId, ?string $cedulaRif, ?string $referencia, ?string $nroControl, ?string $periodo): array
    {
        $qb = $this->createQueryBuilder('d');

        if ($bancoId) {
            $qb->andWhere('d.banco = :bancoId')
               ->setParameter('bancoId', $bancoId);
        }
        if ($cedulaRif) {
            $qb->andWhere('d.cedulaRif LIKE :cedula')
               ->setParameter('cedula', '%' . $cedulaRif . '%');
        }
        if ($referencia) {
            $qb->andWhere('d.referencia LIKE :ref')
               ->setParameter('ref', '%' . $referencia . '%');
        }
        if ($nroControl) {
            $qb->andWhere('d.nroControl LIKE :ctrl')
               ->setParameter('ctrl', '%' . $nroControl . '%');
        }
        if ($periodo) {
            $qb->andWhere('d.mesPago LIKE :periodo OR d.anoPago LIKE :periodo')
               ->setParameter('periodo', '%' . $periodo . '%');
        }

        return $qb->getQuery()->getResult();
    }
}
