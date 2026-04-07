<?php
namespace App\Entity;

use App\Repository\BankStatementRecordRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=BankStatementRecordRepository::class)
 */
class BankStatementRecord {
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
    private $referencia;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    private $descripcion;

    /**
     * @ORM\Column(type="decimal", precision=18, scale=2, nullable=true)
     */
    private $montoBs;

    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     */
    private $estadoConciliacion = 'Pendiente';

    /**
     * @ORM\ManyToOne(targetEntity=Banco::class)
     */
    private $banco;

    public function getId(): ?int { 
        return $this->id; 
    }

    public function getReferencia(): ?string { 
        return $this->referencia; 
    }

    // Corregido: Se usa :self en lugar de :static
    public function setReferencia(?string $referencia): self { 
        $this->referencia = $referencia; 
        return $this; 
    }

    public function getMontoBs(): ?string { 
        return $this->montoBs; 
    }

    public function setMontoBs(?string $montoBs): self { 
        $this->montoBs = $montoBs; 
        return $this; 
    }

    public function getDescripcion(): ?string { 
        return $this->descripcion; 
    }

    public function setDescripcion(?string $descripcion): self { 
        $this->descripcion = $descripcion; 
        return $this; 
    }

    public function getFecha(): ?\DateTimeInterface {
        return $this->fecha;
    }

    public function setFecha(?\DateTimeInterface $fecha): self {
        $this->fecha = $fecha;
        return $this;
    }

    public function getEstadoConciliacion(): ?string {
        return $this->estadoConciliacion;
    }

    public function setEstadoConciliacion(?string $estadoConciliacion): self {
        $this->estadoConciliacion = $estadoConciliacion;
        return $this;
    }

    public function getBanco(): ?Banco { 
        return $this->banco; 
    }

    public function setBanco(?Banco $banco): self {
        $this->banco = $banco;
        return $this;
    }
}