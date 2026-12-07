<?php

namespace App\Form;

use App\Entity\Endpoint;
use App\Entity\HmacConfiguration;
use App\Enum\HmacAlgorithmEnum;
use App\Enum\HmacEncodingEnum;
use App\Repository\EndpointRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class HmacConfigurationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['include_endpoint']) {
            $builder->add('endpoint', EntityType::class, [
                'class' => Endpoint::class,
                'label' => 'Endpoint',
                'choice_label' => static fn (Endpoint $endpoint): string => sprintf(
                    '%s (%s)',
                    $endpoint->getName(),
                    $endpoint->getEffectiveStatus()->label(),
                ),
                'query_builder' => static fn (EndpointRepository $repository) => $repository
                    ->createQueryBuilder('endpoint')
                    ->orderBy('endpoint.createdAt', 'DESC'),
                'placeholder' => 'Choisir un endpoint',
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ]);
        }

        $secretConstraints = [new Assert\Length(max: 4096)];

        if ($options['require_secret']) {
            $secretConstraints[] = new Assert\NotBlank(message: 'Saisissez le secret partagé avec le service émetteur.');
        }

        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
                'help' => 'Un nom pour identifier cette configuration (par exemple Shopify ou Stripe).',
                'attr' => [
                    'class' => 'app-input',
                    'placeholder' => 'Shopify',
                    'autocomplete' => 'off',
                ],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('algorithm', EnumType::class, [
                'class' => HmacAlgorithmEnum::class,
                'label' => 'Algorithme',
                'choice_label' => static fn (HmacAlgorithmEnum $choice): string => $choice->label(),
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('encoding', EnumType::class, [
                'class' => HmacEncodingEnum::class,
                'label' => 'Encodage de la signature',
                'choice_label' => static fn (HmacEncodingEnum $choice): string => $choice->label(),
                'attr' => ['class' => 'app-input'],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('signatureHeader', TextType::class, [
                'label' => 'En-tête de signature',
                'help' => 'Nom exact de l’en-tête HTTP qui contient la signature (insensible à la casse).',
                'attr' => [
                    'class' => 'app-input app-input--mono',
                    'placeholder' => 'X-Shopify-Hmac-Sha256',
                    'autocomplete' => 'off',
                ],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('prefix', TextType::class, [
                'label' => 'Préfixe (optionnel)',
                'help' => 'Préfixe présent dans la valeur de l’en-tête, par exemple sha256=.',
                'required' => false,
                'attr' => [
                    'class' => 'app-input app-input--mono',
                    'placeholder' => 'sha256=',
                    'autocomplete' => 'off',
                ],
                'row_attr' => ['class' => 'app-field'],
            ])
            ->add('secret', PasswordType::class, [
                'label' => 'Secret',
                'mapped' => false,
                'required' => $options['require_secret'],
                'constraints' => $secretConstraints,
                'help' => $options['require_secret']
                    ? 'Chiffré au repos. Il ne sera plus jamais affiché après l’enregistrement.'
                    : 'Enregistré et chiffré. Saisissez un nouveau secret pour le remplacer.',
                'attr' => [
                    'class' => 'app-input app-input--mono',
                    'placeholder' => $options['require_secret']
                        ? 'Secret partagé avec le service émetteur'
                        : 'Nouveau secret (laisser vide pour conserver)',
                    'autocomplete' => 'new-password',
                ],
                'row_attr' => ['class' => 'app-field'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => HmacConfiguration::class,
            'include_endpoint' => true,
            'require_secret' => true,
        ]);
        $resolver->setAllowedTypes('include_endpoint', 'bool');
        $resolver->setAllowedTypes('require_secret', 'bool');
    }
}
