<?php
$projectDir = '/var/www/html/sisconciliacion';
$entityDir = $projectDir . '/src/Entity';
$repoDir = $projectDir . '/src/Repository';

if(!is_dir($entityDir)) mkdir($entityDir, 0777, true);
if(!is_dir($repoDir)) mkdir($repoDir, 0777, true);

$userContent = <<<EOT
<?php
namespace App\Entity;
use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
class User implements UserInterface, PasswordAuthenticatedUserInterface {
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int \$id = null;
    #[ORM\Column(length: 180, unique: true)]
    private ?string \$email = null;
    #[ORM\Column]
    private array \$roles = [];
    #[ORM\Column]
    private ?string \$password = null;
    public function getId(): ?int { return \$this->id; }
    public function getEmail(): ?string { return \$this->email; }
    public function setEmail(string \$email): self { \$this->email = \$email; return \$this; }
    public function getUserIdentifier(): string { return (string) \$this->email; }
    public function getUsername(): string { return (string) \$this->email; }
    public function getRoles(): array { \$roles = \$this->roles; \$roles[] = 'ROLE_USER'; return array_unique(\$roles); }
    public function setRoles(array \$roles): self { \$this->roles = \$roles; return \$this; }
    public function getPassword(): string { return \$this->password; }
    public function setPassword(string \$password): self { \$this->password = \$password; return \$this; }
    public function getSalt(): ?string { return null; }
    public function eraseCredentials() {}
}
EOT;

$userRepoContent = <<<EOT
<?php
namespace App\Repository;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface {
    public function __construct(ManagerRegistry \$registry) {
        parent::__construct(\$registry, User::class);
    }
    public function upgradePassword(PasswordAuthenticatedUserInterface \$user, string \$newHashedPassword): void {
        if (!\$user instanceof User) throw new UnsupportedUserException(sprintf('Not supported.', \get_class(\$user)));
        \$user->setPassword(\$newHashedPassword);
        \$this->getEntityManager()->persist(\$user);
        \$this->getEntityManager()->flush();
    }
}
EOT;

$depositorContent = <<<EOT
<?php
namespace App\Entity;
use App\Repository\DepositorRecordRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DepositorRecordRepository::class)]
class DepositorRecord {
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int \$id = null;
    #[ORM\Column(length: 50, nullable: true)]
    private ?string \$cedulaRif = null;
    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface \$fecha = null;
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 2, nullable: true)]
    private ?string \$monto = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string \$descripcion = null;
    public function getId(): ?int { return \$this->id; }
    public function getCedulaRif(): ?string { return \$this->cedulaRif; }
    public function setCedulaRif(?string \$cedulaRif): static { \$this->cedulaRif = \$cedulaRif; return \$this; }
    public function getFecha(): ?\DateTimeInterface { return \$this->fecha; }
    public function setFecha(?\DateTimeInterface \$fecha): static { \$this->fecha = \$fecha; return \$this; }
    public function getMonto(): ?string { return \$this->monto; }
    public function setMonto(?string \$monto): static { \$this->monto = \$monto; return \$this; }
    public function getDescripcion(): ?string { return \$this->descripcion; }
    public function setDescripcion(?string \$descripcion): static { \$this->descripcion = \$descripcion; return \$this; }
}
EOT;

$depositorRepoContent = <<<EOT
<?php
namespace App\Repository;
use App\Entity\DepositorRecord;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DepositorRecord>
 */
class DepositorRecordRepository extends ServiceEntityRepository {
    public function __construct(ManagerRegistry \$registry) {
        parent::__construct(\$registry, DepositorRecord::class);
    }
}
EOT;

$bankContent = <<<EOT
<?php
namespace App\Entity;
use App\Repository\BankStatementRecordRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BankStatementRecordRepository::class)]
class BankStatementRecord {
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int \$id = null;
    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface \$fecha = null;
    #[ORM\Column(length: 255, nullable: true)]
    private ?string \$referencia = null;
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string \$descripcion = null;
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 2, nullable: true)]
    private ?string \$montoBs = null;
    #[ORM\Column(length: 50, nullable: true)]
    private ?string \$estadoConciliacion = 'Pendiente';
    
    // Setters y Getters sencillos para Maker...
    public function getId(): ?int { return \$this->id; }
    public function getReferencia(): ?string { return \$this->referencia; }
    public function setReferencia(?string \$referencia): static { \$this->referencia = \$referencia; return \$this; }
    public function getMontoBs(): ?string { return \$this->montoBs; }
    public function setMontoBs(?string \$montoBs): static { \$this->montoBs = \$montoBs; return \$this; }
    public function getDescripcion(): ?string { return \$this->descripcion; }
    public function setDescripcion(?string \$descripcion): static { \$this->descripcion = \$descripcion; return \$this; }
}
EOT;

$bankRepoContent = <<<EOT
<?php
namespace App\Repository;
use App\Entity\BankStatementRecord;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
class BankStatementRecordRepository extends ServiceEntityRepository {
    public function __construct(ManagerRegistry \$registry) { parent::__construct(\$registry, BankStatementRecord::class); }
}
EOT;

$salesContent = <<<EOT
<?php
namespace App\Entity;
use App\Repository\SalesRecordRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SalesRecordRepository::class)]
class SalesRecord {
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int \$id = null;
    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface \$fecha = null;
    #[ORM\Column(length: 255, nullable: true)]
    private ?string \$nombreRazonSocial = null;
    #[ORM\Column(length: 50, nullable: true)]
    private ?string \$cedulaRif = null;
    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 2, nullable: true)]
    private ?string \$montoBs = null;
    #[ORM\Column(length: 255, nullable: true)]
    private ?string \$nReferencia = null;
    #[ORM\Column(length: 50, nullable: true)]
    private ?string \$banco = null;
    #[ORM\Column(length: 50, nullable: true)]
    private ?string \$estadoConciliacion = 'Pendiente';

    public function getId(): ?int { return \$this->id; }
    public function getCedulaRif(): ?string { return \$this->cedulaRif; }
    public function setCedulaRif(?string \$cedulaRif): static { \$this->cedulaRif = \$cedulaRif; return \$this; }
    public function getNReferencia(): ?string { return \$this->nReferencia; }
    public function setNReferencia(?string \$nReferencia): static { \$this->nReferencia = \$nReferencia; return \$this; }
    public function getMontoBs(): ?string { return \$this->montoBs; }
    public function setMontoBs(?string \$montoBs): static { \$this->montoBs = \$montoBs; return \$this; }
    public function getBanco(): ?string { return \$this->banco; }
    public function setBanco(?string \$banco): static { \$this->banco = \$banco; return \$this; }
}
EOT;

$salesRepoContent = <<<EOT
<?php
namespace App\Repository;
use App\Entity\SalesRecord;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
class SalesRecordRepository extends ServiceEntityRepository {
    public function __construct(ManagerRegistry \$registry) { parent::__construct(\$registry, SalesRecord::class); }
}
EOT;

// Sin el backslash delante de la variable
file_put_contents($entityDir . '/User.php', $userContent);
file_put_contents($repoDir . '/UserRepository.php', $userRepoContent);
file_put_contents($entityDir . '/DepositorRecord.php', $depositorContent);
file_put_contents($repoDir . '/DepositorRecordRepository.php', $depositorRepoContent);
file_put_contents($entityDir . '/BankStatementRecord.php', $bankContent);
file_put_contents($repoDir . '/BankStatementRecordRepository.php', $bankRepoContent);
file_put_contents($entityDir . '/SalesRecord.php', $salesContent);
file_put_contents($repoDir . '/SalesRecordRepository.php', $salesRepoContent);

echo "¡Entidades Symfony creadas exitosamente dentro de $entityDir!";