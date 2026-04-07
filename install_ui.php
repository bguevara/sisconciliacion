<?php
$projectDir = '/var/www/html/sisconciliacion';

@mkdir($projectDir . '/src/Controller', 0777, true);
@mkdir($projectDir . '/templates/dashboard', 0777, true);
@mkdir($projectDir . '/templates/import', 0777, true);
@mkdir($projectDir . '/templates/components', 0777, true);

$baseTwig = <<<EOT
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{% block title %}Banesco Conciliador{% endblock %}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .glassmorphism { background: rgba(255, 255, 255, 0.65); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.3); }
        .fade-in { animation: fadeIn 0.6s cubic-bezier(0.16, 1, 0.3, 1); }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <!-- Super slim top gradient bar -->
    <div class="h-1 bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 w-full"></div>

    <!-- Modern Minimalist Navbar -->
    <nav class="glassmorphism sticky top-0 z-50 border-b border-gray-100 shadow-sm py-2">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-14">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-blue-700 shadow-lg shadow-indigo-200 flex items-center justify-center text-white font-extrabold text-lg">B</div>
                    <span class="font-bold text-xl tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-slate-900 to-slate-700">SisConciliar</span>
                </div>
                <div class="hidden sm:flex space-x-1">
                    <a href="/" class="px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100 hover:text-indigo-600 transition-all duration-200 {% if app.request.attributes.get('_route') == 'app_dashboard' %}bg-slate-100 text-indigo-600{% endif %}">Dashboard</a>
                    <a href="/import" class="px-3 py-2 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100 hover:text-indigo-600 transition-all duration-200 {% if app.request.attributes.get('_route') == 'app_import' %}bg-slate-100 text-indigo-600{% endif %}">Importar</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto py-10 px-4 sm:px-6 lg:px-8 fade-in">
        {% for label, messages in app.flashes %}
            {% for message in messages %}
                <div class="mb-6 p-4 rounded-xl shadow-md border-l-4 border-emerald-500 bg-emerald-50 text-emerald-800 flex items-center gap-3 fade-in">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p class="font-medium">{{ message }}</p>
                </div>
            {% endfor %}
        {% endfor %}

        {% block body %}{% endblock %}
    </main>
</body>
</html>
EOT;

$dashboardTwig = <<<EOT
{% extends 'base.html.twig' %}
{% block title %}Dashboard | SisConciliar{% endblock %}
{% block body %}
    <div class="mb-10 text-center sm:text-left">
        <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight mb-3">Panel Principal</h1>
        <p class="text-lg text-slate-500 max-w-2xl font-light">Gestiona la conciliación automática entre los estados de cuenta de Banesco y tus facturas internas con gran eficacia.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <!-- New Import Route -->
        <a href="/import" class="group relative block bg-white rounded-3xl p-8 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-300 transform hover:-translate-y-1 overflow-hidden border border-slate-100">
            <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-50 rounded-bl-full -mr-8 -mt-8 transition-transform group-hover:scale-110"></div>
            <div class="relative z-10">
                <div class="w-14 h-14 bg-gradient-to-br from-indigo-500 to-blue-600 rounded-2xl flex items-center justify-center text-white mb-6 shadow-md shadow-indigo-200">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-2">Realizar Conciliación</h3>
                <p class="text-slate-500 text-sm leading-relaxed">Carga tus archivos Excel de banco y ventas para que el motor inteligente busque las coincidencias por monto y referencia o RIF.</p>
            </div>
            <div class="mt-6 flex items-center text-sm font-semibold text-indigo-600 group-hover:text-indigo-700">
                Comenzar proceso <svg class="ml-1 w-4 h-4 transform group-hover:translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </div>
        </a>

        <!-- History Route Placeholder -->
        <a href="#" class="group relative block bg-white rounded-3xl p-8 shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition-all duration-300 transform hover:-translate-y-1 overflow-hidden border border-slate-100">
            <div class="absolute top-0 right-0 w-32 h-32 bg-emerald-50 rounded-bl-full -mr-8 -mt-8 transition-transform group-hover:scale-110"></div>
            <div class="relative z-10">
                <div class="w-14 h-14 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-2xl flex items-center justify-center text-white mb-6 shadow-md shadow-emerald-200">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-2">Historial y Archivos</h3>
                <p class="text-slate-500 text-sm leading-relaxed">Ver las conciliaciones pasadas y descargar los archivos resultantes. (Próximamente)</p>
            </div>
        </a>
    </div>
{% endblock %}
EOT;

$importTwig = <<<EOT
{% extends 'base.html.twig' %}
{% block title %}Importar Archivos | SisConciliar{% endblock %}
{% block body %}
<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-[2rem] shadow-[0_20px_50px_rgb(0,0,0,0.05)] overflow-hidden border border-slate-100 relative">
        <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-blue-400 to-indigo-500"></div>
        <div class="p-8 sm:p-12">
            <h2 class="text-3xl font-extrabold text-slate-800 mb-3">Sube tus archivos Excel</h2>
            <p class="text-slate-500 mb-8 text-lg font-light">Nuestro motor comparará automáticamente los montos, referencias y cédulas.</p>

            <form action="{{ path('app_import_process') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Bank Statement -->
                    <div class="group relative rounded-2xl border-2 border-dashed border-slate-200 hover:border-indigo-400 bg-slate-50/50 hover:bg-indigo-50/30 transition-all p-6 text-center">
                        <div class="inline-flex w-16 h-16 rounded-full bg-white shadow-sm items-center justify-center text-indigo-500 mb-4 group-hover:scale-110 transition-transform">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        </div>
                        <h4 class="text-lg font-bold text-slate-800 mb-1">Estado de Cuenta Banesco</h4>
                        <p class="text-sm text-slate-500 mb-4 px-2">Archivo descargado directamente de Banesco online.</p>
                        <label class="cursor-pointer relative z-10 bg-white text-indigo-600 border border-indigo-200 hover:bg-indigo-50 hover:border-indigo-300 font-semibold py-2 px-4 rounded-xl shadow-sm transition-all focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-indigo-500">
                            <span>Elegir archivo XLSX</span>
                            <input name="bank_statement" type="file" required class="sr-only" accept=".xlsx,.xls">
                        </label>
                    </div>

                    <!-- Sales Record -->
                    <div class="group relative rounded-2xl border-2 border-dashed border-slate-200 hover:border-emerald-400 bg-slate-50/50 hover:bg-emerald-50/30 transition-all p-6 text-center">
                        <div class="inline-flex w-16 h-16 rounded-full bg-white shadow-sm items-center justify-center text-emerald-500 mb-4 group-hover:scale-110 transition-transform">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        </div>
                        <h4 class="text-lg font-bold text-slate-800 mb-1">Registro de Ventas</h4>
                        <p class="text-sm text-slate-500 mb-4 px-2">Tu control interno de cobros, recibos o facturación.</p>
                        <label class="cursor-pointer relative z-10 bg-white text-emerald-600 border border-emerald-200 hover:bg-emerald-50 hover:border-emerald-300 font-semibold py-2 px-4 rounded-xl shadow-sm transition-all focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-emerald-500">
                            <span>Elegir archivo XLSX</span>
                            <input name="sales_record" type="file" required class="sr-only" accept=".xlsx,.xls">
                        </label>
                    </div>
                </div>

                <div class="mt-10 border-t border-slate-100 pt-8 flex justify-center">
                    <button type="submit" class="group relative inline-flex items-center justify-center px-10 py-4 font-bold text-white transition-all duration-200 bg-slate-900 font-pj rounded-2xl focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-slate-900 shadow-[0_10px_20px_rgb(0,0,0,0.15)] hover:shadow-[0_15px_30px_rgb(0,0,0,0.25)] hover:-translate-y-1">
                        <svg class="w-6 h-6 mr-2 transition-transform group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        Comenzar Cruce Automático
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
{% endblock %}
EOT;

$dashController = <<<EOT
<?php
namespace App\Controller;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
class DashboardController extends AbstractController {
    #[Route('/', name: 'app_dashboard')]
    public function index(): Response {
        return \$this->render('dashboard/index.html.twig');
    }
}
EOT;

$importController = <<<EOT
<?php
namespace App\Controller;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ImportReconcileController extends AbstractController {
    #[Route('/import', name: 'app_import')]
    public function index(): Response {
        return \$this->render('import/index.html.twig');
    }

    #[Route('/import/process', name: 'app_import_process', methods: ['POST'])]
    public function process(Request \$request): Response {
        \$bankFile = \$request->files->get('bank_statement');
        \$salesFile = \$request->files->get('sales_record');
        
        if (!\$bankFile || !\$salesFile) {
            \$this->addFlash('error', 'Debes subir ambos archivos para realizar la conciliación.');
            return \$this->redirectToRoute('app_import');
        }
        
        // Logic for PhpSpreadsheet will follow here...
        \$this->addFlash('success', '¡Archivos recibidos! El motor de validación y extracción PhpSpreadsheet se creará en el siguiente paso.');
        
        return \$this->redirectToRoute('app_dashboard');
    }
}
EOT;

file_put_contents($projectDir . '/templates/base.html.twig', $baseTwig);
file_put_contents($projectDir . '/templates/dashboard/index.html.twig', $dashboardTwig);
file_put_contents($projectDir . '/templates/import/index.html.twig', $importTwig);
file_put_contents($projectDir . '/src/Controller/DashboardController.php', $dashController);
file_put_contents($projectDir . '/src/Controller/ImportReconcileController.php', $importController);

echo "UI Controllers and Twig Templates successfully created.\n";

