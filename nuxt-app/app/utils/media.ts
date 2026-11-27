export const appendFileOrUrl = (
  formData: FormData,
  key: string,
  value?: File | string | null,
) => {
  if (value instanceof File) {
    formData.append(key, value);
  } else if (typeof value === "string") {
    formData.append(`${key}_url`, value);
  } else if (value === null) {
    formData.append(`remove_${key}`, "1");
  }
};
