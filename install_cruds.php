<?php
$projectDir = '/var/www/html/sisconciliacion';
if(!is_dir($projectDir . '/config')) $projectDir = 'z:/var/www/html/sisconciliacion';

$dirs = ['/src/Form', '/templates/security', '/templates/user', '/templates/depositor_record'];
foreach($dirs as $d) @mkdir($projectDir . $d, 0777, true);

// --- 1. Security Configuration ---
$securityYaml = <<<YAML
security:
    password_hashers:
        Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'
    providers:
        app_user_provider:
            entity:
                class: App\Entity\User
                property: email
    firewalls:
        dev:
            pattern: ^/(_(profiler|wdt)|css|images|js)/
            security: false
        main:
            lazy: true
            provider: app_user_provider
            form_login:
                login_path: app_login
                check_path: app_login
                enable_csrf: true
            logout:
                path: app_logout
    access_control:
        - { path: ^/login, roles: PUBLIC_ACCESS }
        - { path: ^/, roles: ROLE_USER }
YAML;
file_put_contents($projectDir . '/config/packages/security.yaml', $securityYaml);

// --- 2. Security Controller ---
$secController = <<<PHP
<?php
namespace App\Controller;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController {
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils \$authenticationUtils): Response {
        if (\$this->getUser()) return \$this->redirectToRoute('app_dashboard');
        \$error = \$authenticationUtils->getLastAuthenticationError();
        \$lastUsername = \$authenticationUtils->getLastUsername();
        return \$this->render('security/login.html.twig', ['last_username' => \$lastUsername, 'error' => \$error]);
    }
    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void { throw new \LogicException('Este método es interceptado por Symfony.'); }
}
PHP;
file_put_contents($projectDir . '/src/Controller/SecurityController.php', $secController);

// --- 3. Login Twig ---
$loginTwig = <<<TWIG
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar Sesión | SisConciliación</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gradient-to-br from-indigo-500 to-blue-600 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white/90 backdrop-blur-xl rounded-3xl shadow-2xl overflow-hidden p-8 border border-white/50 transform transition hover:scale-[1.01]">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white text-2xl font-black shadow-lg shadow-indigo-300 mb-4">B</div>
            <h2 class="text-3xl font-extrabold text-slate-900">Bienvenido</h2>
            <p class="text-slate-500 text-sm mt-2">SisConciliación Segura</p>
        </div>
        <form method="post" class="space-y-6">
            {% if error %}
                <div class="bg-red-50 text-red-600 p-3 rounded-xl text-sm border border-red-100">{{ error.messageKey|trans(error.messageData, 'security') }}</div>
            {% endif %}
            <div>
                <label for="inputEmail" class="block text-sm font-semibold text-slate-700 mb-2">Correo Electrónico</label>
                <input type="email" value="{{ last_username }}" name="email" id="inputEmail" autocomplete="email" required autofocus class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all shadow-sm">
            </div>
            <div>
                <label for="inputPassword" class="block text-sm font-semibold text-slate-700 mb-2">Contraseña</label>
                <input type="password" name="password" id="inputPassword" autocomplete="current-password" required class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition-all shadow-sm">
            </div>
            <input type="hidden" name="_csrf_token" value="{{ csrf_token('authenticate') }}">
            <button class="w-full py-3 px-4 bg-gradient-to-r from-slate-900 to-slate-800 hover:from-slate-800 hover:to-slate-700 text-white rounded-xl font-bold shadow-lg shadow-slate-400/30 transform transition hover:-translate-y-0.5" type="submit">
                Entrar al Sistema
            </button>
        </form>
    </div>
</body>
</html>
TWIG;
file_put_contents($projectDir . '/templates/security/login.html.twig', $loginTwig);

// --- 4. Form Types ---
$formTypes = <<<PHP
<?php
namespace App\Form;
use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserType extends AbstractType {
    public function buildForm(FormBuilderInterface \$builder, array \$options): void {
        \$builder->add('email', EmailType::class, ['label' => 'Correo'])->add('password', PasswordType::class, ['label' => 'Contraseña', 'required' => false]);
    }
    public function configureOptions(OptionsResolver \$resolver): void { \$resolver->setDefaults(['data_class' => User::class]); }
}
PHP;
file_put_contents($projectDir . '/src/Form/UserType.php', $formTypes);

$depositorForm = <<<PHP
<?php
namespace App\Form;
use App\Entity\DepositorRecord;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\DateType;

class DepositorRecordType extends AbstractType {
    public function buildForm(FormBuilderInterface \$builder, array \$options): void {
        \$builder->add('cedulaRif', null, ['label' => 'Cédula o R.I.F.'])
                ->add('fecha', DateType::class, ['widget' => 'single_text', 'label' => 'Fecha'])
                ->add('monto', null, ['label' => 'Monto Bs.'])
                ->add('descripcion', null, ['label' => 'Descripción o Detalle']);
    }
    public function configureOptions(OptionsResolver \$resolver): void { \$resolver->setDefaults(['data_class' => DepositorRecord::class]); }
}
PHP;
file_put_contents($projectDir . '/src/Form/DepositorRecordType.php', $depositorForm);

// --- 5. CRUD Controllers ---
$userCtrl = <<<PHP
<?php
namespace App\Controller;
use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/user')]
class UserController extends AbstractController {
    #[Route('/', name: 'app_user_index', methods: ['GET'])]
    public function index(UserRepository \$userRepository): Response {
        return \$this->render('user/index.html.twig', ['users' => \$userRepository->findAll()]);
    }
    #[Route('/new', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(Request \$request, UserRepository \$userRepository, UserPasswordHasherInterface \$hasher): Response {
        \$user = new User();
        \$form = \$this->createForm(UserType::class, \$user);
        \$form->handleRequest(\$request);
        if (\$form->isSubmitted() && \$form->isValid()) {
            \$user->setPassword(\$hasher->hashPassword(\$user, \$form->get('password')->getData() ?? '123456'));
            \$userRepository->add(\$user, true);
            return \$this->redirectToRoute('app_user_index');
        }
        return \$this->renderForm('user/new.html.twig', ['user' => \$user, 'form' => \$form]);
    }
}
PHP;
file_put_contents($projectDir . '/src/Controller/UserController.php', $userCtrl);

$depCtrl = <<<PHP
<?php
namespace App\Controller;
use App\Entity\DepositorRecord;
use App\Form\DepositorRecordType;
use App\Repository\DepositorRecordRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/depositors')]
class DepositorRecordController extends AbstractController {
    #[Route('/', name: 'app_depositor_index', methods: ['GET'])]
    public function index(DepositorRecordRepository \$repo): Response {
        return \$this->render('depositor_record/index.html.twig', ['depositor_records' => \$repo->findAll()]);
    }
    #[Route('/new', name: 'app_depositor_new', methods: ['GET', 'POST'])]
    public function new(Request \$request, DepositorRecordRepository \$repo): Response {
        \$record = new DepositorRecord();
        \$form = \$this->createForm(DepositorRecordType::class, \$record);
        \$form->handleRequest(\$request);
        if (\$form->isSubmitted() && \$form->isValid()) {
            \$repo->add(\$record, true);
            return \$this->redirectToRoute('app_depositor_index');
        }
        return \$this->renderForm('depositor_record/new.html.twig', ['record' => \$record, 'form' => \$form]);
    }
}
PHP;
file_put_contents($projectDir . '/src/Controller/DepositorRecordController.php', $depCtrl);

// --- 6. Twig templates ---
$twigConfig = <<<YAML
twig:
    default_path: '%kernel.project_dir%/templates'
    form_themes: ['tailwind_2_layout.html.twig']
YAML;
file_put_contents($projectDir . '/config/packages/twig.yaml', $twigConfig);

$userIndex = <<<TWIG
{% extends 'base.html.twig' %}
{% block title %}Usuarios{% endblock %}
{% block body %}
<div class="glassmorphism p-8 rounded-3xl shadow-lg border border-white">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Gestión de Usuarios</h1>
        <a href="{{ path('app_user_new') }}" class="px-5 py-2 bg-indigo-600 text-white rounded-xl shadow font-semibold hover:bg-indigo-700">Crear Usuario</a>
    </div>
    <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-100 text-slate-600 uppercase text-xs font-semibold">
                    <th class="p-4 border-b">ID</th><th class="p-4 border-b">Email</th>
                </tr>
            </thead>
            <tbody>
            {% for user in users %}
                <tr class="hover:bg-slate-50 transition border-b">
                    <td class="p-4 text-sm">{{ user.id }}</td><td class="p-4 font-medium">{{ user.email }}</td>
                </tr>
            {% else %}
                <tr><td colspan="2" class="p-8 text-center text-slate-500">No hay usuarios...</td></tr>
            {% endfor %}
            </tbody>
        </table>
    </div>
</div>
{% endblock %}
TWIG;
file_put_contents($projectDir . '/templates/user/index.html.twig', $userIndex);
file_put_contents($projectDir . '/templates/depositor_record/index.html.twig', str_replace(['Usuarios', 'app_user_new', 'Crear Usuario', 'users', 'user.email'], ['Depositantes Manuales', 'app_depositor_new', 'Registrar Depositante', 'depositor_records', 'user.cedulaRif'], $userIndex));

$userNew = <<<TWIG
{% extends 'base.html.twig' %}
{% block title %}Nuevo Resgistro{% endblock %}
{% block body %}
<div class="max-w-2xl mx-auto glassmorphism p-8 rounded-3xl shadow-lg border border-white">
    <h1 class="text-2xl font-bold mb-6">Crear Nuevo Registro</h1>
    <div class="space-y-4">
        {{ form_start(form, {'attr': {'class': 'space-y-6'}}) }}
            {{ form_widget(form) }}
            <button class="w-full py-3 bg-indigo-600 font-bold px-4 rounded-xl text-white shadow-lg hover:bg-indigo-700">Guardar Detalles</button>
        {{ form_end(form) }}
    </div>
    <div class="mt-4"><a href="javascript:history.back()" class="text-indigo-500 font-semibold underline">← Volver</a></div>
</div>
{% endblock %}
TWIG;
file_put_contents($projectDir . '/templates/user/new.html.twig', $userNew);
file_put_contents($projectDir . '/templates/depositor_record/new.html.twig', $userNew);

echo "¡Seguridad y CRUDs autogenerados localmente con éxito!\n";

