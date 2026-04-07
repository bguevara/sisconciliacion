<?php
namespace App\Form;
use App\Entity\DepositorRecord;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use App\Entity\Banco;

class DepositorRecordType extends AbstractType {
    public function buildForm(FormBuilderInterface $builder, array $options): void {
        $builder->add('cedulaRif', null, ['label' => 'Cédula o R.I.F.'])
                ->add('referencia', null, ['label' => 'Nº Referencia / Transferencia', 'attr' => ['placeholder' => 'Ej: 123456']])
                ->add('nroControl', null, ['label' => 'Nro de Control (Opcional)', 'attr' => ['placeholder' => 'Ej: 00-123456']])
                ->add('fecha', DateType::class, ['widget' => 'single_text', 'label' => 'Fecha'])
                ->add('monto', null, ['label' => 'Monto Bs.'])
                ->add('descripcion', null, ['label' => 'Descripción o Detalle'])
                ->add('banco', EntityType::class, [
                    'class' => Banco::class,
                    'choice_label' => 'nombreBanco',
                    'label' => 'Banco de Origen / Destino',
                    'placeholder' => 'Seleccione un banco',
                ])
                ->add('mesPago', ChoiceType::class, [
                    'label' => 'Mes del Pago',
                    'placeholder' => 'Seleccione un mes',
                    'choices' => [
                        'Enero' => 'Enero',
                        'Febrero' => 'Febrero',
                        'Marzo' => 'Marzo',
                        'Abril' => 'Abril',
                        'Mayo' => 'Mayo',
                        'Junio' => 'Junio',
                        'Julio' => 'Julio',
                        'Agosto' => 'Agosto',
                        'Septiembre' => 'Septiembre',
                        'Octubre' => 'Octubre',
                        'Noviembre' => 'Noviembre',
                        'Diciembre' => 'Diciembre',
                    ]
                ])
                ->add('anoPago', null, [
                    'label' => 'Año del Pago',
                    'attr' => ['placeholder' => 'Ej: 2024'],
                ]);
    }
    public function configureOptions(OptionsResolver $resolver): void { $resolver->setDefaults(['data_class' => DepositorRecord::class]); }
}