<?php
namespace App\Entity;

use App\Repository\DepositorRecordRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=DepositorRecordRepository::class)
 */
class DepositorRecord {
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=50, nullable=true)
     */
    private $cedulaRif;

    /**
     * @ORM\Column(type="date", nullable=true)
     */
    private $fecha;

    /**
     * @ORM\Column(type="decimal", precision=18, scale=2, nullable=true)
     */
    private $monto;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    private $descripcion;

    /**
     * @ORM\ManyToOne(targetEntity=Banco::class)
     */
    private $banco;

    /**
     * @ORM\Column(type="string", length=20, nullable=true)
     */
    private $mesPago;

    /**
     * @ORM\Column(type="string", length=4, nullable=true)
     */
    private $anoPago;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $referencia;

    /**
     * @ORM\Column(type="string", length=100, nullable=true)
     */
    private $nroControl;

    public function getId(): ?int { return $this->id; }

    public function getCedulaRif(): ?string { return $this->cedulaRif; }

    // CAMBIO: Se usa :self en lugar de :static
    public function setCedulaRif(?string $cedulaRif): self { 
        $this->cedulaRif = $cedulaRif; 
        return $this; 
    }

    public function getFecha(): ?\DateTimeInterface { return $this->fecha; }

    public function setFecha(?\DateTimeInterface $fecha): self { 
        $this->fecha = $fecha; 
        return $this; 
    }

    public function getMonto(): ?string { return $this->monto; }

    public function setMonto(?string $monto): self { 
        $this->monto = $monto; 
        return $this; 
    }

    public function getDescripcion(): ?string { return $this->descripcion; }

    public function setDescripcion(?string $descripcion): self { 
        $this->descripcion = $descripcion; 
        return $this; 
    }

    public function getBanco(): ?Banco { return $this->banco; }

    public function setBanco(?Banco $banco): self {
        $this->banco = $banco;
        return $this;
    }

    public function getMesPago(): ?string { return $this->mesPago; }

    public function setMesPago(?string $mesPago): self {
        $this->mesPago = $mesPago;
        return $this;
    }

    public function getAnoPago(): ?string { return $this->anoPago; }

    public function setAnoPago(?string $anoPago): self {
        $this->anoPago = $anoPago;
        return $this;
    }

    public function getReferencia(): ?string { return $this->referencia; }

    public function setReferencia(?string $referencia): self {
        $this->referencia = $referencia;
        return $this;
    }

    public function getNroControl(): ?string { return $this->nroControl; }

    public function setNroControl(?string $nroControl): self {
        $this->nroControl = $nroControl;
        return $this;
    }
}