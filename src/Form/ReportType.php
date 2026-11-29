<?php

namespace App\Form;

use App\Dto\ReportCriteria;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ReportType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $choices = [];
        $fieldAttributes = [];

        foreach (ReportCriteria::fieldCatalog() as $table => $fields) {
            $label = ucfirst($table);
            $choices[$label] = array_flip($fields);

            foreach ($fields as $field => $fieldLabel) {
                $fieldAttributes[$field] = ['data-table' => $table];
            }
        }

        $builder
            ->add('table', ChoiceType::class, [
                'label' => 'Tabla a exportar',
                'choices' => [
                    'Movimientos' => 'transacciones',
                    'Cuentas y billeteras' => 'cuentas',
                    'Categorías' => 'categorias',
                    'Atajos' => 'atajos',
                ],
            ])
            ->add('from', DateType::class, [
                'label' => 'Desde',
                'widget' => 'single_text',
                'html5' => true,
                'required' => false,
            ])
            ->add('to', DateType::class, [
                'label' => 'Hasta',
                'widget' => 'single_text',
                'html5' => true,
                'required' => false,
            ])
            ->add('fields', ChoiceType::class, [
                'label' => 'Campos a incluir',
                'multiple' => true,
                'expanded' => true,
                'choices' => $choices,
                'choice_attr' => $fieldAttributes,
                'attr' => ['class' => 'report-field-list'],
            ])
            ->add('format', ChoiceType::class, [
                'label' => 'Formato',
                'choices' => [
                    'Excel (XLSX)' => 'xlsx',
                    'CSV (compatible con Excel)' => 'csv',
                    'PDF' => 'pdf',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReportCriteria::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'report';
    }
}
