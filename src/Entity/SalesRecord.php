<?php
namespace App\Entity;

use App\Repository\SalesRecordRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=SalesRecordRepository::class)
 */
class SalesRecord {
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="date", nullable=true)
     */
    private $fecha;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $nombreRazonSocial;

    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     */
    private $cedulaRif;

    /**
     * @ORM\Column(type="decimal", precision=18, scale=2, nullable=true)
     */
    private $montoBs;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $nReferencia;

    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     */
    private $banco;

    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     */
    private $estadoConciliacion = 'Pendiente';

    public function getId(): ?int { 
        return $this->id; 
    }

    public function getCedulaRif(): ?string { 
        return $this->cedulaRif; 
    }

    // Corregido: :self en lugar de :static
    public function setCedulaRif(?string $cedulaRif): self { 
        $this->cedulaRif = $cedulaRif; 
        return $this; 
    }

    public function getNReferencia(): ?string { 
        return $this->nReferencia; 
    }

    public function setNReferencia(?string $nReferencia): self { 
        $this->nReferencia = $nReferencia; 
        return $this; 
    }

    public function getMontoBs(): ?string { 
        return $this->montoBs; 
    }

    public function setMontoBs(?string $montoBs): self { 
        $this->montoBs = $montoBs; 
        return $this; 
    }

    public function getBanco(): ?string { 
        return $this->banco; 
    }

    public function setBanco(?string $banco): self { 
        $this->banco = $banco; 
        return $this; 
    }

    public function getFecha(): ?\DateTimeInterface {
        return $this->fecha;
    }

    public function setFecha(?\DateTimeInterface $fecha): self {
        $this->fecha = $fecha;
        return $this;
    }

    public function getNombreRazonSocial(): ?string {
        return $this->nombreRazonSocial;
    }

    public function setNombreRazonSocial(?string $nombreRazonSocial): self {
        $this->nombreRazonSocial = $nombreRazonSocial;
        return $this;
    }

    public function getEstadoConciliacion(): ?string {
        return $this->estadoConciliacion;
    }

    public function setEstadoConciliacion(?string $estadoConciliacion): self {
        $this->estadoConciliacion = $estadoConciliacion;
        return $this;
    }
}