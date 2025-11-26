import React from "react";

import { useQuery } from "@tanstack/react-query";

import { useAPI } from "@/hooks/useAPI";

import { StarIcon } from "@radix-ui/react-icons";

import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/Select";
import TagsField from "@/components/ui/TagsField";
import MediaField from "@/components/ui/MediaField";
import WysiwygField from "@/components/ui/WysiwygField";

import * as SelectRadix from "@radix-ui/react-select";
import * as Checkbox from "@radix-ui/react-checkbox";
import * as RadioGroup from "@radix-ui/react-radio-group";
import * as Switch from "@radix-ui/react-switch";

import { ChevronDownIcon, CheckIcon } from "@radix-ui/react-icons";

import DateTimePicker from "react-datetime-picker";
import "react-datetime-picker/dist/DateTimePicker.css";
import "react-calendar/dist/Calendar.css";
import "react-clock/dist/Clock.css";

import { useFieldValidation } from "@/hooks/useFieldValidation";

interface Product {
  id: number;
  name: string;
  slug: string;
  type: string;
  price: string;
  image: string[] | null;
}

export interface DynamicField {
  id: string;
  type: string;
  title: string;
  description?: string;
  value: any;
  required?: boolean;
  parent?: string;
  options?: Record<string, string>;
  min?: number;
  max?: number;
  step?: number;
  rows?: number;
  placeholder?: string;
  multiple?: boolean;
  media_type?: string;
  validation?: Record<string, any> | null;
  meta_field?: boolean;
}

interface DynamicFieldRendererProps {
  field: DynamicField;
  asyncOptions?: boolean;
  // value: any;
  onChange?: (value: any) => void; // Changed to a simpler callback
  // onChange: (fieldId: string, isMeta: boolean | undefined, value: any) => void;
  formApi: any; // TanStack Form API instance
  validationRules?: {
    required?: boolean;
    minLength?: number;
    maxLength?: number;
    min?: number;
    max?: number;
    pattern?: RegExp;
    custom?: (value: any) => string | null;
  };
}

export const DynamicFieldRenderer: React.FC<DynamicFieldRendererProps> = ({
  field,
  //   value,
  onChange,
  asyncOptions,
  formApi,
  validationRules,
}) => {
  const { get } = useAPI();
  const validateField = useFieldValidation(field, validationRules);

  // Fetch products for selection
  const { data: productsData, isLoading: isLoadingProducts } = useQuery({
    queryKey: ["products"],
    queryFn: () => get("/products?per_page=50"),
    enabled: asyncOptions && field.type === "product_select" && !field.value, // Only fetch if no specific product is set
  });

  const products: Product[] = productsData?.products || [];

  const renderField = () => {
    // The component now relies solely on TanStack Form
    return (
      <formApi.Field
        name={field.id}
        // validatorAdapter={myValidator()}
        // The validators will run on change and blur, powered by TanStack Form
        validators={{
          onChange: validateField,
          onMount: validateField, // Validate on mount to ensure initial value is valid
          // onBlur: validateField,
        }}
      >
        {(fieldApi: any) => {
          // fieldApi provides everything: value, errors, and the change handler.
          // This is the clean, single-source-of-truth approach.
          return renderFieldInput(
            fieldApi.state.value,
            fieldApi.handleChange, // Use the built-in handleChange
            fieldApi.handleBlur,
            fieldApi.state.meta.errors,
            fieldApi.state.meta.isTouched,
          );
        }}
      </formApi.Field>
    );
  };

  const renderFieldInput = (
    currentValue: any,
    handleChange: (value: any) => void,
    handleBlur?: () => void,
    errors?: string[],
    isTouched?: boolean,
  ) => {
    const showErrors = isTouched && errors && errors.length > 0;
    switch (field.type) {
      case "text":
        return (
          <div>
            <input
              type="text"
              value={currentValue || ""}
              onChange={(e) => handleChange(e.target.value)}
              onBlur={handleBlur}
              placeholder={field.placeholder}
              className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
            />
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "number":
        return (
          <div>
            <input
              type="number"
              value={currentValue || 0}
              onChange={(e) => handleChange(e.target.value)}
              onBlur={handleBlur}
              placeholder={field.placeholder}
              className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
            />
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "textarea":
        return (
          <div>
            <textarea
              value={currentValue || ""}
              onChange={(e) => handleChange(e.target.value)}
              onBlur={handleBlur}
              rows={field.rows || 4}
              placeholder={field.placeholder}
              className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
            />
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "select":
        return (
          <div>
            <Select
              value={currentValue || ""}
              onValueChange={(value) => {
                handleChange(value);
                if (onChange) {
                  onChange(value);
                }
              }}
            >
              <SelectTrigger className="w-full">
                <SelectValue placeholder={field.placeholder || "Choose a status..."} />
              </SelectTrigger>
              <SelectContent>
                {field.options &&
                  Object.entries(field.options)
                    .filter(([optionValue]) => optionValue !== "")
                    .map(([optionValue, optionLabel]) => (
                      <SelectItem key={optionValue} value={optionValue}>
                        {optionLabel}
                      </SelectItem>
                    ))}
              </SelectContent>
            </Select>
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "range":
        return (
          <div>
            <div className="space-y-2">
              <input
                type="range"
                min={field.min || 0}
                max={field.max || 100}
                step={field.step || 1}
                value={currentValue || field.min || 0}
                onChange={(e) => handleChange(parseInt(e.target.value))}
                onBlur={handleBlur}
                className="w-full h-2 bg-gray-200 rounded-lg appearance-none cursor-pointer slider"
              />
              <div className="flex justify-between items-center">
                <span className="text-sm text-gray-500">{field.min || 0}</span>
                <div className="flex items-center space-x-1">
                  {field.id === "rating" && (
                    <>
                      {[1, 2, 3, 4, 5].map((star) => (
                        <StarIcon
                          key={star}
                          className={`w-4 h-4 ${star <= (currentValue || 0) ? "text-yellow-400 fill-current" : "text-gray-300"}`}
                        />
                      ))}
                      <span className="ml-2 text-sm font-medium">{currentValue || field.min || 0}</span>
                    </>
                  )}
                  {field.id !== "rating" && <span className="text-sm font-medium">{currentValue || field.min || 0}</span>}
                </div>
                <span className="text-sm text-gray-500">{field.max || 100}</span>
              </div>
            </div>
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );
      case "datetime":
        return (
          <div>
            <DateTimePicker
              onChange={(value) => handleChange(value)}
              value={currentValue && currentValue !== "" ? new Date(currentValue) : null}
              format="y-MM-dd h:mm:ss a"
              className="w-full"
              calendarIcon={null}
              clearIcon={null}
              disableClock={false}
              locale="en-US"
            />
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "checkbox":
        if (field.options) {
          // Multiple checkboxes
          const selectedValues = Array.isArray(currentValue) ? currentValue : [];
          return (
            <div>
              <div className="space-y-2">
                {Object.entries(field.options).map(([optionValue, optionLabel]) => (
                  <label key={optionValue} className="flex items-center space-x-2">
                    <Checkbox.Root
                      checked={selectedValues.includes(optionValue)}
                      onCheckedChange={(checked) => {
                        const newValues = checked ? [...selectedValues, optionValue] : selectedValues.filter((v) => v !== optionValue);
                        handleChange(newValues);
                      }}
                      onBlur={handleBlur}
                      className="flex h-5 w-5 items-center justify-center rounded border border-gray-300 bg-white shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 data-[state=checked]:bg-primary-600 data-[state=checked]:border-primary-600"
                    >
                      <Checkbox.Indicator>
                        <CheckIcon className="h-4 w-4 text-white" />
                      </Checkbox.Indicator>
                    </Checkbox.Root>
                    <span className="text-sm">{optionLabel}</span>
                  </label>
                ))}
              </div>
              {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
            </div>
          );
        } else {
          // Single checkbox
          return (
            <div>
              <label className="flex items-center space-x-2">
                <Checkbox.Root
                  checked={!!currentValue}
                  onCheckedChange={(checked) => handleChange(checked)}
                  onBlur={handleBlur}
                  className="flex h-5 w-5 items-center justify-center rounded border border-gray-300 bg-white shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 data-[state=checked]:bg-primary-600 data-[state=checked]:border-primary-600"
                >
                  <Checkbox.Indicator>
                    <CheckIcon className="h-4 w-4 text-white" />
                  </Checkbox.Indicator>
                </Checkbox.Root>
                <span className="text-sm">{field.title}</span>
              </label>
              {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
            </div>
          );
        }
      case "radio":
        return (
          <div>
            <RadioGroup.Root
              value={currentValue || ""}
              onValueChange={(value) => handleChange(value)}
              onBlur={handleBlur}
              className="space-y-2"
            >
              {field.options &&
                Object.entries(field.options).map(([optionValue, optionLabel]) => (
                  <label key={optionValue} className="flex items-center space-x-2">
                    <RadioGroup.Item
                      value={optionValue}
                      className="h-5 w-5 rounded-full border border-gray-300 bg-white shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 data-[state=checked]:border-primary-600"
                    >
                      <RadioGroup.Indicator className="flex items-center justify-center w-full h-full relative after:content-[''] after:block after:w-2.5 after:h-2.5 after:rounded-full after:bg-primary-600" />
                    </RadioGroup.Item>
                    <span className="text-sm">{optionLabel}</span>
                  </label>
                ))}
            </RadioGroup.Root>
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "switcher":
        return (
          <div>
            <Switch.Root
              checked={!!currentValue}
              onCheckedChange={(checked) => handleChange(checked)}
              onBlur={handleBlur}
              className="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 data-[state=checked]:bg-primary-600 data-[state=unchecked]:bg-gray-200"
            >
              <Switch.Thumb className="inline-block h-4 w-4 transform rounded-full bg-white transition-transform data-[state=checked]:translate-x-6 data-[state=unchecked]:translate-x-1" />
            </Switch.Root>
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "media":
        return (
          <div>
            <MediaField value={currentValue} onChange={handleChange} multiple={field.multiple} mediaType={field.media_type} />
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "tags":
        return (
          <div>
            <TagsField value={currentValue} onChange={handleChange} placeholder={field.placeholder || "Enter tags..."} />
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "wysiwyg":
        return (
          <div>
            <WysiwygField
              value={currentValue || ""}
              onChange={handleChange}
              placeholder={field.placeholder || "Enter content..."}
              minHeight={field.rows ? field.rows * 20 : 200}
            />
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      case "product_select":
        return (
          <div className="space-y-2">
            <SelectRadix.Root value={currentValue || ""} onValueChange={(value) => handleChange(value)}>
              <SelectRadix.Trigger className="w-full flex items-center justify-between px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                <SelectRadix.Value placeholder={field.placeholder || "Select"} />
                <SelectRadix.Icon>
                  <ChevronDownIcon />
                </SelectRadix.Icon>
              </SelectRadix.Trigger>
              <SelectRadix.Portal>
                <SelectRadix.Content className="bg-white border border-gray-200 rounded-md shadow-lg max-h-60 overflow-y-auto z-50">
                  <SelectRadix.Viewport>
                    {isLoadingProducts ? (
                      <div className="p-4 text-center text-gray-500">Loading products...</div>
                    ) : (
                      products.map((product) => (
                        <SelectRadix.Item
                          key={product.id}
                          value={product.id.toString()}
                          className="flex items-center space-x-3 px-3 py-2 hover:bg-gray-50 cursor-pointer data-[highlighted]:bg-blue-50 data-[highlighted]:outline-none"
                        >
                          <SelectRadix.ItemText className="flex items-center space-x-3">
                            {product.image && <img src={product.image[0]} alt={product.name} className="w-8 h-8 object-cover rounded" />}
                            <div>
                              <div className="font-medium">{product.name}</div>
                              <div className="text-sm text-gray-500">${product.price}</div>
                            </div>
                          </SelectRadix.ItemText>
                          <SelectRadix.ItemIndicator>
                            <CheckIcon />
                          </SelectRadix.ItemIndicator>
                        </SelectRadix.Item>
                      ))
                    )}
                  </SelectRadix.Viewport>
                </SelectRadix.Content>
              </SelectRadix.Portal>
            </SelectRadix.Root>
            {showErrors && <div className="mt-1 text-sm text-red-600">{errors.join(", ")}</div>}
          </div>
        );

      default:
        return <div className="text-gray-500 italic">Unsupported field type: {field.type}</div>;
    }
  };
  return (
    <div className="dynamic-field">
      <label className="block text-sm font-medium text-gray-700">
        {field.title}
        {field.required && <span className="required ml-1">*</span>}
      </label>
      {renderField()}
      {field.description && <p className="description">{field.description}</p>}
    </div>
  );
};
