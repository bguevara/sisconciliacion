<?php

namespace App\Entity;

use App\Repository\BancoRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=BancoRepository::class)
 */
class Banco
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=10)
     */
    private $codigoBanco;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $nombreBanco;

    /**
     * @ORM\Column(type="boolean")
     */
    private $activo = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCodigoBanco(): ?string
    {
        return $this->codigoBanco;
    }

    public function setCodigoBanco(string $codigoBanco): self
    {
        $this->codigoBanco = $codigoBanco;

        return $this;
    }

    public function getNombreBanco(): ?string
    {
        return $this->nombreBanco;
    }

    public function setNombreBanco(string $nombreBanco): self
    {
        $this->nombreBanco = $nombreBanco;

        return $this;
    }

    public function isActivo(): ?bool
    {
        return $this->activo;
    }

    public function setActivo(bool $activo): self
    {
        $this->activo = $activo;

        return $this;
    }
}
